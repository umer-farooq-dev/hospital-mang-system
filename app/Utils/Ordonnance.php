<?php

namespace App\Utils;

use App\Models\IpdPrescription;
use App\Models\MasterListItem;
use App\Models\Medicine;
use App\Models\OpdPrescription;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Carbon;

/** The printed "Ordonnance médicale" (A5): same layout for consultations, stays and the Prescriptions menu. */
class Ordonnance
{
    public static function fromOpd(OpdPrescription $p): array
    {
        $visit = $p->patient;
        $lines = $p->opdPrescriptionItems->map(fn ($i) => self::line($i->medicine->name ?? '', [
            $i->dosage, MasterListItem::label('meal_timing', $i->time, ''), MasterListItem::label('dose_interval', $i->dose_interval, ''),
            MasterListItem::label('dose_duration', $i->day, ''),
        ], $i->instruction))->all();

        return self::build($visit?->patient?->patientUser, $visit?->doctor, $p->created_at,
            __('messages.ordonnance.ref_opd').' '.($visit->opd_number ?? ''), $lines, $p->other_medicines, $p->header_note, $p->footer_note);
    }

    public static function fromIpd(IpdPrescription $p): array
    {
        $stay = $p->patient;
        $lines = $p->ipdPrescriptionItems->map(fn ($i) => self::line($i->medicine->name ?? '', [
            $i->dosage, MasterListItem::label('meal_timing', $i->time, ''), MasterListItem::label('dose_interval', $i->dose_interval, ''),
            MasterListItem::label('dose_duration', $i->day, ''),
        ], $i->instruction))->all();

        return self::build($stay?->patient?->patientUser, $stay?->doctor, $p->created_at,
            __('messages.ordonnance.ref_ipd').' '.($stay->ipd_number ?? ''), $lines, null, $p->header_note, $p->footer_note);
    }

    public static function fromPrescription(Prescription $p): array
    {
        $lines = [];
        foreach ($p->getMedicine as $i) {
            $days = (int) $i->day;
            $lines[] = self::line(Medicine::whereKey($i->medicine)->value('name') ?? '', [
                $i->dosage, MasterListItem::label('meal_timing', $i->time, ''), MasterListItem::label('dose_interval', $i->dose_interval, ''),
                $days > 0 ? trans_choice('messages.ordonnance.days', $days, ['n' => $days]) : '',
            ], $i->comment);
        }

        return self::build($p->patient?->patientUser, $p->doctor, $p->created_at, null, $lines, null, null, null);
    }

    private static function line(string $name, array $parts, ?string $note): array
    {
        return ['name' => trim($name), 'how' => implode(' · ', array_filter(array_map(fn ($x) => trim((string) $x), $parts), 'strlen')),
            'note' => trim((string) $note)];
    }

    private static function build(?User $user, $doctor, $date, ?string $ref, array $lines, ?string $others, ?string $header, ?string $footer): array
    {
        $settings = getSettingValue();
        $age = $user && $user->dob ? Carbon::parse($user->dob)->age : null;

        return [
            'clinic' => ['name' => getAppName(), 'logo' => getLogoUrl(), 'address' => $settings['hospital_address']['value'] ?? '',
                'phone' => $settings['hospital_phone']['value'] ?? '', 'email' => $settings['hospital_email']['value'] ?? ''],
            'date' => Carbon::parse($date ?? now())->format('d/m/Y'),
            'last_name' => $user->last_name ?? '', 'first_name' => $user->first_name ?? '',
            'age' => $age ? trans_choice('messages.ordonnance.years', $age, ['n' => $age]) : null,
            'sex' => $user ? ((int) $user->gender === 1 ? __('messages.ordonnance.female') : __('messages.ordonnance.male')) : null,
            'ref' => $ref, 'lines' => $lines,
            'others' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $others)), 'strlen')),
            'header' => trim((string) $header), 'footer' => trim((string) $footer),
            'doctor' => $doctor?->doctorUser ? trim('Dr '.$doctor->doctorUser->first_name.' '.$doctor->doctorUser->last_name) : '',
            'speciality' => $doctor ? (string) ($doctor->department->title ?? $doctor->specialist ?? '') : '',
        ];
    }
}
