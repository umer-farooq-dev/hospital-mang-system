<?php

namespace App\Http\Controllers;

use App\Models\ConsultationRate;
use App\Models\DoctorDepartment;
use App\Models\ItemPrice;
use App\Models\Module;
use App\Models\PriceList;
use App\Models\PricePeriod;
use App\Models\PublicHoliday;
use App\Repositories\PriceListRepository;
use Flash;
use Illuminate\Http\Request;

/**
 * Price lists and surcharge periods (Hospital Charges > Price lists), and the tariff grid.
 */
class PriceListController extends AppBaseController
{
    /** @var PriceListRepository */
    private $priceListRepository;

    public function __construct(PriceListRepository $priceListRepo)
    {
        $this->priceListRepository = $priceListRepo;
    }

    public function index()
    {
        $lists = PriceList::orderBy('sort_order')->get();
        $periods = PricePeriod::orderBy('id')->get();
        $rates = ConsultationRate::orderBy('sort_order')->orderBy('id')->get();
        $holidays = PublicHoliday::orderBy('date')->get();
        $departments = DoctorDepartment::orderBy('title')->pluck('title', 'id');
        $doctors = \App\Models\Doctor::with('doctorUser')->get()->mapWithKeys(fn ($d) => [$d->id => $d->doctorUser?->full_name ?? ''])->filter()->sort();
        $dailyIds = \App\Repositories\IpdBillRepository::dailyCharges()->pluck('id')->all();
        $stayIds = \App\Repositories\IpdBillRepository::stayCharges()->pluck('id')->all();
        $optionalStayIds = \App\Repositories\IpdBillRepository::optionalStayCharges()->pluck('id')->all();
        $chargeOptions = \App\Models\Charge::with('chargeCategory')->orderBy('code')->get()
            ->mapWithKeys(fn ($c) => [$c->id => trim($c->code.($c->chargeCategory ? ' — '.$c->chargeCategory->name : '').' · '.formatMoney($c->standard_charge))]);

        $periodCategories = \App\Models\ChargeCategory::orderBy('name')->pluck('name', 'id');

        return view('price_lists.index', compact('lists', 'periods', 'rates', 'holidays', 'departments', 'doctors', 'dailyIds', 'stayIds', 'optionalStayIds', 'chargeOptions', 'periodCategories'));
    }

    public function updateRates(Request $request)
    {
        $this->priceListRepository->saveRates((array) $request->input('rates', []), $request->input('new_rate'),
            (array) $request->input('holidays', []), $request->input('new_holiday'));
        Flash::success(__('messages.consultation_rate.title').' '.__('messages.common.updated_successfully'));

        return redirect(route('price-lists.index').'#consultation-rates');
    }

    public function update(Request $request)
    {
        $this->priceListRepository->saveLists((array) $request->input('lists', []), $request->input('new'), $request->input('default_id'));
        Flash::success(__('messages.price_list.price_lists').' '.__('messages.common.updated_successfully'));

        return redirect(route('price-lists.index'));
    }

    public function updatePeriods(Request $request)
    {
        $this->priceListRepository->savePeriods((array) $request->input('periods', []), $request->input('new_period'), $request->input('bed_charge_basis'),
            $request->has('ipd_daily_charges') ? (array) $request->input('ipd_daily_charges') : null,
            $request->has('ipd_stay_charges') ? (array) $request->input('ipd_stay_charges') : null,
            $request->has('ipd_stay_optional_charges') ? (array) $request->input('ipd_stay_optional_charges') : null);
        Flash::success(__('messages.price_list.periods').' '.__('messages.common.updated_successfully'));

        return redirect(route('price-lists.index'));
    }

    public function tariff(Request $request)
    {
        // Same on/off switch as the price lists screen (Settings > Modules).
        abort_unless(Module::where('route', 'price-lists.index')->where('is_active', 1)->exists(), 404);
        $type = array_key_exists($request->get('type'), ItemPrice::ITEM_TYPES) ? $request->get('type') : array_key_first(ItemPrice::ITEM_TYPES);
        $search = trim((string) $request->get('search')) ?: null;
        $items = $this->priceListRepository->tariffItems($type, $search);
        $default = PriceList::defaultList();
        $lists = PriceList::where('is_active', true)->where('id', '!=', $default?->id)->orderBy('sort_order')->get();

        return view('price_lists.tariff', compact('type', 'search', 'items', 'default', 'lists'));
    }

    public function updateTariff(Request $request)
    {
        $type = $request->input('type');
        abort_unless(array_key_exists($type, ItemPrice::ITEM_TYPES), 404);
        $this->priceListRepository->saveTariff($type, (array) $request->input('rows', []));
        Flash::success(__('messages.price_list.tariff').' '.__('messages.common.updated_successfully'));

        return redirect(route('price-lists.tariff', array_filter(['type' => $type, 'search' => $request->input('search'), 'page' => $request->input('page')])));
    }

    /** Import an outside grid (e.g. the CNAMU referential): choose the grid and the source. */
    public function importForm()
    {
        $lists = $this->importLists();
        $referentials = \App\Utils\TariffMatcher::referentials();

        return view('price_lists.import', compact('lists', 'referentials') + ['matches' => null]);
    }

    /** Each act of the clinic with the closest act of the source and its price; nothing is saved yet. */
    public function importPreview(Request $request)
    {
        $referentials = \App\Utils\TariffMatcher::referentials();
        $data = $request->validate([
            'price_list_id' => ['required', 'integer', \Illuminate\Validation\Rule::in($this->importLists()->pluck('id')->all())],
            'source' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(array_keys($referentials), ['file']))],
            'file' => 'required_if:source,file|nullable|file|mimes:csv,txt|max:4096',
        ], [], ['price_list_id' => __('messages.tariff_import.list'), 'source' => __('messages.tariff_import.source'), 'file' => __('messages.tariff_import.file')]);
        $source = $data['source'] === 'file'
            ? \App\Utils\TariffMatcher::readCsv($request->file('file')->getRealPath())
            : array_values(array_filter($referentials[$data['source']]['acts'], fn ($row) => ! empty($row['price'])));
        if (! $source) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => __('messages.tariff_import.empty')]);
        }
        $matches = \App\Utils\TariffMatcher::match($source);
        $current = ItemPrice::where('price_list_id', $data['price_list_id'])->whereIn('priceable_type', \App\Utils\TariffMatcher::TYPES)
            ->get()->mapWithKeys(fn ($p) => [$p->priceable_type.':'.$p->priceable_id => $p->price]);
        foreach ($matches as &$match) {
            $match['current'] = $current[$match['type'].':'.$match['id']] ?? null;
        }
        unset($match);
        $lists = $this->importLists();
        $referentials = \App\Utils\TariffMatcher::referentials();
        $list = $lists->firstWhere('id', (int) $data['price_list_id']);
        $sourceCount = count($source);

        return view('price_lists.import', compact('lists', 'referentials', 'matches', 'list', 'sourceCount') + ['chosenSource' => $data['source']]);
    }

    /** Saves the ticked prices in the chosen grid. */
    public function importApply(Request $request)
    {
        $data = $request->validate([
            'price_list_id' => ['required', 'integer', \Illuminate\Validation\Rule::in($this->importLists()->pluck('id')->all())],
            'selection' => 'required|json',
        ]);
        $rows = collect(json_decode($data['selection'], true))->filter(fn ($row) => is_array($row)
            && in_array($row['type'] ?? null, \App\Utils\TariffMatcher::TYPES, true) && (int) ($row['id'] ?? 0) > 0 && is_numeric($row['price'] ?? null) && $row['price'] >= 0);
        $saved = 0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($rows, $data, &$saved) {
            foreach ($rows as $row) {
                [$class] = ItemPrice::ITEM_TYPES[$row['type']];
                if (! $class::whereKey((int) $row['id'])->exists()) {
                    continue;
                }
                ItemPrice::updateOrCreate(['priceable_type' => $row['type'], 'priceable_id' => (int) $row['id'], 'price_list_id' => (int) $data['price_list_id']],
                    ['price' => round((float) $row['price'], 2)]);
                $saved++;
            }
        });
        Flash::success(__('messages.tariff_import.done', ['count' => $saved, 'list' => PriceList::find($data['price_list_id'])?->label]));

        return redirect(route('price-lists.tariff'));
    }

    /** Grids that can receive imported prices: every grid but the default one (its prices are the acts' own prices). */
    private function importLists()
    {
        $default = PriceList::defaultList();

        return PriceList::where('id', '!=', $default?->id)->orderBy('sort_order')->get();
    }
}
