<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // the stay's own choice of once-per-stay acts (null: the acts ticked by default)
        if (! Schema::hasColumn('ipd_patient_departments', 'stay_charge_ids')) {
            Schema::table('ipd_patient_departments', function (Blueprint $table) {
                $table->json('stay_charge_ids')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('ipd_patient_departments', function (Blueprint $table) {
            $table->dropColumn('stay_charge_ids');
        });
    }
};
