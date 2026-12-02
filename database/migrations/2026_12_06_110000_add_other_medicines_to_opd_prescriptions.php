<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Medicines the doctor writes by hand (not in the hospital's list). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opd_prescriptions', function (Blueprint $table) {
            $table->text('other_medicines')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('opd_prescriptions', function (Blueprint $table) {
            $table->dropColumn('other_medicines');
        });
    }
};
