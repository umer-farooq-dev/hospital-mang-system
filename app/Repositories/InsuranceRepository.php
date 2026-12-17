<?php

namespace App\Repositories;

use App\Models\CoverageRule;
use App\Models\Insurance;
use App\Models\InsuranceDisease;
use Arr;
use Exception;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Validator;

/**
 * Class InsuranceRepository
 *
 * @version February 22, 2020, 9:01 am UTC
 */
class InsuranceRepository extends BaseRepository
{
    protected $fieldSearchable = [
        'name',
        'service_tax',
        'insurance_no',
        'insurance_code',
    ];

    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    public function model()
    {
        return Insurance::class;
    }

    public function store($input)
    {
        $diseaseItemInputArray = Arr::only($input, ['disease_name', 'disease_charge']);

        $input = $this->benefitLimits($input);
        $insurance = Insurance::create(Arr::except($input, ['disease_name', 'disease_charge', 'coverage', 'website_logo']));
        $this->saveLogo($insurance, $input);
        $this->syncCoverageRules($insurance, $input['coverage'] ?? []);

        $diseaseItemInput = $this->prepareInputForDiseaseItem($diseaseItemInputArray);

        foreach ($diseaseItemInput as $key => $data) {
            $data['insurance_id'] = $insurance->id;
            $validator = Validator::make($data, InsuranceDisease::$rules);

            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException($validator->errors()->first());
            }
            $data['disease_charge'] = removeCommaFromNumbers($data['disease_charge']);
            $disease = InsuranceDisease::create($data);
        }

        return true;
    }

    private function saveLogo(Insurance $insurance, array $input): void
    {
        if (! empty($input['website_logo'])) {
            $insurance->clearMediaCollection(Insurance::LOGO_PATH);
            $insurance->addMedia($input['website_logo'])->toMediaCollection(Insurance::LOGO_PATH, config('app.media_disc'));
        }
    }

    /** Yearly maximum per person and modules (name, kinds of service, yearly maximum) from the form; empty rows dropped. */
    private function benefitLimits(array $input): array
    {
        $input['annual_limit'] = filled($input['annual_limit'] ?? null) ? $input['annual_limit'] : null;
        if (array_key_exists('coverage_modules', $input)) {
            $modules = [];
            foreach ((array) $input['coverage_modules'] as $row) {
                $kinds = array_values(array_intersect((array) ($row['kinds'] ?? []), CoverageRule::KINDS));
                if (! filled($row['name'] ?? null) && ! $kinds) {
                    continue;
                }
                $validator = Validator::make($row, ['name' => 'required|string|max:100', 'cap' => 'required|numeric|min:0'], [],
                    ['name' => __('messages.coverage.module_name'), 'cap' => __('messages.coverage.module_cap')]);
                if ($validator->fails() || ! $kinds) {
                    throw new UnprocessableEntityHttpException($validator->fails() ? $validator->errors()->first() : __('messages.coverage.module_kinds_required'));
                }
                $modules[] = ['name' => trim($row['name']), 'kinds' => $kinds, 'cap' => (float) $row['cap']];
            }
            $input['coverage_modules'] = $modules ?: null;
        }

        return $input;
    }

    /** Replace the payer's coverage rules with the rows of the form. */
    public function syncCoverageRules(Insurance $insurance, array $rows): void
    {
        $insurance->coverageRules()->delete();
        foreach ($rows as $row) {
            $row = array_map(fn ($v) => $v === '' ? null : $v, (array) $row);
            $validator = Validator::make($row, CoverageRule::rules(), [], [
                'coverage_percent' => __('messages.coverage.percent'), 'max_amount' => __('messages.coverage.max_amount'),
                'discount_percent' => __('messages.coverage.discount'), 'item_kind' => __('messages.coverage.kind'),
                'price_ceiling' => __('messages.coverage.price_ceiling'), 'annual_max' => __('messages.coverage.annual_max'),
            ]);
            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException($validator->errors()->first());
            }
            CoverageRule::create([
                'insurance_id' => $insurance->id,
                'doctor_department_id' => $row['doctor_department_id'] ?? null,
                'charge_category_id' => $row['charge_category_id'] ?? null,
                'item_kind' => $row['item_kind'] ?? null,
                'coverage_percent' => $row['coverage_percent'] ?? null,
                'discount_percent' => $row['discount_percent'] ?? null,
                'not_covered' => ! empty($row['not_covered']),
                'needs_approval' => ! empty($row['needs_approval']),
                'max_amount' => $row['max_amount'] ?? null,
                'price_ceiling' => $row['price_ceiling'] ?? null,
                'annual_max' => $row['annual_max'] ?? null,
            ]);
        }
    }

    public function prepareInputForDiseaseItem($input)
    {
        $items = [];
        foreach ($input as $key => $data) {
            foreach ((array) $data as $index => $value) {
                $items[$index][$key] = $value;
            }
        }

        // Disease charges are optional (a partner company has none): skip blank rows.
        return array_filter($items, fn ($item) => filled($item['disease_name'] ?? null) || filled($item['disease_charge'] ?? null));
    }

    public function getDisease()
    {
        $disease = InsuranceDisease::all();

        return $disease;
    }

    public function getInsuranceDisease($insuranceId)
    {
        $diseases = InsuranceDisease::whereInsuranceId($insuranceId)->get();

        return $diseases;
    }

    public function update($insurance, $input)
    {
        $diseaseItemInputArray = Arr::only($input, ['disease_name', 'disease_charge']);

        $input = $this->benefitLimits($input);
        $insurance->update(Arr::except($input, ['coverage', 'website_logo']));
        $this->saveLogo($insurance, $input);
        $this->syncCoverageRules($insurance, $input['coverage'] ?? []);

        $disease = InsuranceDisease::whereInsuranceId($insurance->id);
        $disease->delete();
        $diseaseItemInput = $this->prepareInputForDiseaseItem($diseaseItemInputArray);

        foreach ($diseaseItemInput as $key => $data) {
            $data['insurance_id'] = $insurance->id;
            $validator = Validator::make($data, InsuranceDisease::$rules);

            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException($validator->errors()->first());
            }
            $data['disease_charge'] = removeCommaFromNumbers($data['disease_charge']);
            InsuranceDisease::create($data);
        }

        return true;
    }

    public function delete($insuranceId)
    {
        try {
            $insurance = Insurance::find($insuranceId);
            $insurance->delete();
            $insuranceDisease = InsuranceDisease::whereInsuranceId($insuranceId);
            $insuranceDisease->delete();

            return true;
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }
}
