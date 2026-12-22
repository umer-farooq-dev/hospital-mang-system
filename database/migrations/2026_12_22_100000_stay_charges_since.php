<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

// Fees once per stay were switched on before this date existed: bills issued before now keep their lines.
return new class extends Migration
{
    public function up(): void
    {
        if (Setting::where('key', 'ipd_stay_charges')->where('value', '!=', '')->exists()
            && ! Setting::where('key', 'ipd_stay_charges_since')->exists()) {
            Setting::create(['key' => 'ipd_stay_charges_since', 'value' => now()->toDateTimeString()]);
        }
    }

    public function down(): void
    {
    }
};
