<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A fixed consultation price for a service, a patient age band, days and hours.
 * Rates are tried in their order; the first that matches gives the price, before any price list.
 */
class ConsultationRate extends Model
{
    protected $table = 'consultation_rates';

    protected $fillable = ['name', 'doctor_department_id', 'doctor_id', 'specialty', 'price_list_id', 'pregnancy', 'insured', 'urgent', 'age_min', 'age_max', 'days', 'holidays', 'start_time', 'end_time', 'price', 'sort_order', 'is_active'];

    protected $casts = [
        'doctor_department_id' => 'integer',
        'price_list_id' => 'integer',
        'doctor_id' => 'integer',
        'pregnancy' => 'boolean',
        'insured' => 'boolean',
        'urgent' => 'boolean',
        'age_min' => 'integer',
        'age_max' => 'integer',
        'holidays' => 'boolean',
        'price' => 'float',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'doctor_department_id' => 'nullable|integer|exists:doctor_departments,id',
            'doctor_id' => 'nullable|integer|exists:doctors,id',
            'urgent' => 'nullable|in:0,1',
            'specialty' => 'nullable|string|max:100',
            'price_list_id' => 'nullable|integer|exists:price_lists,id',
            'pregnancy' => 'nullable|in:0,1',
            'insured' => 'nullable|in:0,1',
            'age_min' => 'nullable|integer|min:0|max:150',
            'age_max' => 'nullable|integer|min:0|max:150|gte:age_min',
            'days' => 'nullable|array',
            'days.*' => 'integer|between:1,7',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'price' => 'required|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(DoctorDepartment::class, 'doctor_department_id');
    }

    public function dayList(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->days))));
    }

    /** Accents and case do not count: "Médecin Généraliste" contains "generaliste". */
    private static function plain(?string $text): string
    {
        return Str::lower(Str::ascii((string) $text));
    }

    /** The doctor's speciality contains one of the words (comma separated); no word = every doctor. */
    public function matchesSpecialty(?string $specialist): bool
    {
        $words = array_filter(array_map(fn ($w) => self::plain(trim($w)), explode(',', (string) $this->specialty)));

        return ! $words || Str::contains(self::plain($specialist), $words);
    }

    /** No day ticked = every day, unless only "public holidays" is ticked. */
    public function matches(?int $departmentId, ?int $age, Carbon $at, bool $holiday, ?string $specialist = null, ?int $priceListId = null, bool $pregnant = false, bool $urgent = false, ?int $doctorId = null, ?bool $insured = null): bool
    {
        // for insured patients only, or only for those without an insurance on file
        if ($this->insured !== null && $this->insured !== (bool) $insured) {
            return false;
        }
        if ($this->urgent !== null && $this->urgent !== $urgent) {
            return false;
        }
        if ($this->doctor_id && $this->doctor_id !== $doctorId) {
            return false;
        }
        if ($this->price_list_id && $this->price_list_id !== $priceListId) {
            return false;
        }
        if ($this->pregnancy !== null && $this->pregnancy !== $pregnant) {
            return false;
        }
        if ($this->doctor_department_id && $this->doctor_department_id !== $departmentId) {
            return false;
        }
        if (! $this->matchesSpecialty($specialist)) {
            return false;
        }
        if (($this->age_min !== null || $this->age_max !== null) && $age === null) {
            return false;
        }
        if (($this->age_min !== null && $age < $this->age_min) || ($this->age_max !== null && $age > $this->age_max)) {
            return false;
        }
        $days = $this->dayList();
        $onDay = $days ? in_array($at->dayOfWeekIso, $days) : ! $this->holidays;
        if (! $onDay && ! ($this->holidays && $holiday)) {
            return false;
        }

        return PricePeriod::inHours($at, $this->start_time, $this->end_time);
    }

    /** The desk asks "pregnant?" only when a rate depends on it. */
    public static function usesPregnancy(): bool
    {
        return self::where('is_active', true)->whereNotNull('pregnancy')->exists();
    }

    /** The desk shows "emergency consultation" only when a rate is for emergencies. */
    public static function usesUrgency(): bool
    {
        return self::where('is_active', true)->where('urgent', true)->exists();
    }

    /**
     * Price of a consultation with this doctor for this patient at that time, or null when no rate applies.
     * For an emergency, the emergency rates are tried first, whatever their order.
     */
    public static function priceFor(int $doctorId, ?int $patientId, $at = null, ?int $priceListId = null, bool $pregnant = false, bool $urgent = false): ?float
    {
        $rates = self::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        if ($urgent) {
            $rates = $rates->sortBy(fn (self $rate) => $rate->urgent === true ? 0 : 1)->values();
        }
        if ($rates->isEmpty()) {
            return null;
        }
        $at = Carbon::parse($at ?? now());
        $doctor = Doctor::whereKey($doctorId)->first(['id', 'doctor_department_id', 'specialist']);
        $departmentId = $doctor?->doctor_department_id;
        $dob = $patientId ? Patient::with('patientUser')->find($patientId)?->patientUser?->dob : null;
        $age = $dob ? (int) Carbon::parse($dob)->diffInYears($at) : null;
        $holiday = PublicHoliday::isHoliday($at);
        // insured = an active insurance on file for the day, whatever the price list of the visit
        $insured = $patientId && $rates->contains(fn (self $rate) => $rate->insured !== null) && PatientInsurance::where('patient_id', $patientId)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhereDate('valid_from', '<=', $at))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $at))->exists();

        return $rates->first(fn (self $rate) => $rate->matches($departmentId ? (int) $departmentId : null, $age, $at, $holiday, $doctor?->specialist, $priceListId, $pregnant, $urgent, $doctorId, $insured))?->price;
    }
}
