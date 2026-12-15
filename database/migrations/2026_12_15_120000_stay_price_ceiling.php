<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The insurer's ceiling per act for a hospital stay (back of the card), like the desk's. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ipd_patient_departments', function (Blueprint $table) {
            $table->decimal('price_ceiling', 12, 2)->nullable();
        });
        \Illuminate\Support\Facades\Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('ipd_patient_departments', function (Blueprint $table) {
            $table->dropColumn('price_ceiling');
        });
    }
};
