<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Emergency consultation: a consultation rate can be for one doctor and for emergencies only,
// and the visit remembers it was an emergency (receipt, reports).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->unsignedInteger('doctor_id')->nullable()->after('doctor_department_id');
            $table->boolean('urgent')->nullable()->after('pregnancy');
        });
        Schema::table('opd_patient_departments', function (Blueprint $table) {
            $table->boolean('is_urgent')->default(false)->after('is_old_patient');
        });
    }

    public function down(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->dropColumn(['doctor_id', 'urgent']);
        });
        Schema::table('opd_patient_departments', function (Blueprint $table) {
            $table->dropColumn('is_urgent');
        });
    }
};
