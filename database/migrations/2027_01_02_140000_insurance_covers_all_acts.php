<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A payer that takes everything (e.g. an NGO at 100 %): even the acts the tariff marks as covered by no payer. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('insurances', 'covers_all_acts')) {
            Schema::table('insurances', fn (Blueprint $table) => $table->boolean('covers_all_acts')->default(false));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('insurances', 'covers_all_acts')) {
            Schema::table('insurances', fn (Blueprint $table) => $table->dropColumn('covers_all_acts'));
        }
    }
};
