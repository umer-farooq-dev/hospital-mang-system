<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Insurer invoices of consultations alone: the kind "consultation" needs a longer column. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_invoices', function (Blueprint $table) {
            $table->string('kind', 20)->default('care')->change();
        });
    }

    public function down(): void
    {
        Schema::table('claim_invoices', function (Blueprint $table) {
            $table->string('kind', 10)->default('care')->change();
        });
    }
};
