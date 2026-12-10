<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A rate can target doctors by speciality (e.g. "pédiatre"), since a service mixes GPs and specialists. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->string('specialty', 100)->nullable()->after('doctor_department_id');
        });
    }

    public function down(): void
    {
        Schema::table('consultation_rates', function (Blueprint $table) {
            $table->dropColumn('specialty');
        });
    }
};
