<?php

use App\Models\MasterListItem;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Default list items and the discharge template were seeded in English; only untouched defaults are translated. */
    private const ITEMS = [
        ['dose_duration', 1, 'Only one day', '1 jour'],
        ['dose_duration', 3, 'Upto Three days', "Jusqu'à 3 jours"],
        ['dose_duration', 7, 'Upto One week', "Jusqu'à 1 semaine"],
        ['dose_duration', 14, 'Upto two week', "Jusqu'à 2 semaines"],
        ['dose_duration', 30, 'Upto one month', "Jusqu'à 1 mois"],
        ['dose_interval', 1, 'Daily morning', 'Le matin'],
        ['dose_interval', 2, 'Daily morning and evening', 'Matin et soir'],
        ['dose_interval', 3, 'Daily morning, noon, and evening', 'Matin, midi et soir'],
        ['dose_interval', 4, '4 times in a day', '4 fois par jour'],
        ['meal_timing', 0, 'After Meal', 'Après le repas'],
        ['meal_timing', 1, 'Before Meal', 'Avant le repas'],
    ];

    private const TEMPLATE_EN = "Patient: {patient_name} ({patient_id}), {age}, {gender}\nAdmitted on {admission_date} under {doctor} ({department}), IPD no. {ipd_number}.\nDischarged on {discharge_date} after {stay_days} day(s). Condition at discharge: {outcome}.\n\nDiagnosis:\n{diagnosis}\n\nOperations:\n{operations}\n\nTreatment during the stay:\n\nTreatment at home:\n\nFollow-up:\n";

    private const TEMPLATE_FR = "Patient : {patient_name} ({patient_id}), {age}, {gender}\nHospitalisé(e) le {admission_date} dans le service {department}, sous la responsabilité de {doctor}. N° d'hospitalisation : {ipd_number}.\nSorti(e) le {discharge_date} après {stay_days} jour(s). État à la sortie : {outcome}.\n\nDiagnostic :\n{diagnosis}\n\nInterventions :\n{operations}\n\nTraitement pendant le séjour :\n\nTraitement à domicile :\n\nSuivi :\n";

    public function up(): void
    {
        foreach (self::ITEMS as [$type, $code, $english, $french]) {
            MasterListItem::where('type', $type)->where('code', $code)->where('name', $english)->update(['name' => $french]);
        }
        $template = Setting::where('key', 'discharge_summary_template')->first();
        if ($template && str_replace("\r\n", "\n", (string) $template->value) === self::TEMPLATE_EN) {
            $template->update(['value' => self::TEMPLATE_FR]);
        }
    }

    public function down(): void
    {
    }
};
