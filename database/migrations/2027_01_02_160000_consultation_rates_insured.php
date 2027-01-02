<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A consultation rate can be for patients with an insurance on file, without one, or for both (null). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('consultation_rates', 'insured')) {
            Schema::table('consultation_rates', fn (Blueprint $table) => $table->boolean('insured')->nullable()->after('pregnancy'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('consultation_rates', 'insured')) {
            Schema::table('consultation_rates', fn (Blueprint $table) => $table->dropColumn('insured'));
        }
    }
};
