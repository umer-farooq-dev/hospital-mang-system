<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Quantité des prestations" by service: a tariff category can count in a doctors' service.
 * Letterhead of printed reports: a title above the clinic name (e.g. the foundation) and its logo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('charge_categories', 'doctor_department_id')) {
            Schema::table('charge_categories', function (Blueprint $table) {
                $table->unsignedBigInteger('doctor_department_id')->nullable()->after('charge_type');
            });
        }
        foreach (['letterhead_title', 'foundation_logo'] as $key) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => '', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('charge_categories', fn (Blueprint $table) => $table->dropColumn('doctor_department_id'));
        DB::table('settings')->whereIn('key', ['letterhead_title', 'foundation_logo'])->delete();
    }
};
