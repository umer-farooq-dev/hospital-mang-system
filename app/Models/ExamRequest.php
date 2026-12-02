<?php

namespace App\Models;

use App\Utils\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Exams prescribed by the doctor. Nothing is priced here: the desk turns the exams the patient
 * takes into an ExamOrder, with the insurance and price list of that moment.
 */
class ExamRequest extends Model
{
    protected $fillable = ['number', 'patient_id', 'doctor_id', 'opd_patient_department_id', 'tests', 'placed_tests', 'outside_exams', 'clinical_info', 'user_id', 'cancelled_at'];

    protected $casts = ['patient_id' => 'integer', 'doctor_id' => 'integer', 'opd_patient_department_id' => 'integer',
        'tests' => 'array', 'placed_tests' => 'array', 'cancelled_at' => 'datetime'];

    public static function rules(): array
    {
        return [
            'tests' => 'required_without:outside_exams|array',
            'tests.*' => ['string', 'regex:'.ExamOrder::TEST_KEY],
            'outside_exams' => 'nullable|string|max:2000',
            'clinical_info' => 'nullable|string|max:2000',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** Catalogue exams not yet taken to the cashier. */
    public function remaining(): array
    {
        return $this->cancelled_at ? [] : array_values(array_diff($this->tests ?? [], $this->placed_tests ?? []));
    }

    /** Requests of a patient with exams still to pay, newest first. */
    public static function pendingFor(int $patientId): Collection
    {
        return self::with('doctor.doctorUser')->where('patient_id', $patientId)->whereNull('cancelled_at')->latest('id')->get()
            ->filter(fn (self $r) => $r->remaining() !== [])->values();
    }

    /** "pathology_test:12" => name, for the keys given (a deleted exam is left out). */
    public static function names(array $keys): array
    {
        $names = [];
        foreach ($keys as $key) {
            [$type, $id] = explode(':', $key) + [null, null];
            $test = isset(ExamOrder::TEST_TYPES[$type]) ? ExamOrder::TEST_TYPES[$type]::find((int) $id) : null;
            if ($test) {
                $names[$key] = $test->test_name ?? $test->name ?? $test->code;
            }
        }

        return $names;
    }

    public function markPlaced(array $tests): void
    {
        $this->update(['placed_tests' => array_values(array_unique(array_merge($this->placed_tests ?? [], array_intersect($this->tests ?? [], $tests))))]);
    }

    public static function newNumber(): string
    {
        $prefix = trim((string) Stock::setting('exam_request_prefix', 'EX')) ?: 'EX';
        $year = (int) now()->format('Y');
        $last = self::where('number', 'like', $prefix.'-'.$year.'-%')->orderByDesc('id')->value('number');

        return Certificate::nextNumber($prefix, $year, $last);
    }
}
