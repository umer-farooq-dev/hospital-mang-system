<?php

use Illuminate\Database\Migrations\Migration;

/** The clinic asked that an insured patient's policy be selected by default on visits and exams (Settings > Reception > Default payer). */
return new class extends Migration
{
    public function up(): void
    {
        // through the model: setting reads are cached and flushed by its events
        \App\Models\Setting::updateOrCreate(['key' => 'default_payer'], ['value' => 'policy']);
    }

    public function down(): void
    {
        \App\Models\Setting::where('key', 'default_payer')->first()?->update(['value' => 'self']);
    }
};
