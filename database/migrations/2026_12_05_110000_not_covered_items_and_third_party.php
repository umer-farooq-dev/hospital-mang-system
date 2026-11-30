<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acts and exams no insurer covers (set in the tariff), and the third-party code of an accounting line
 * (Sage "N° tiers": an insurer's or a supplier's own code).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('item_prices', 'not_covered')) {
            Schema::table('item_prices', fn (Blueprint $t) => $t->boolean('not_covered')->nullable()->after('assistant_share_percent'));
        }
        if (! Schema::hasColumn('journal_lines', 'third_party')) {
            Schema::table('journal_lines', fn (Blueprint $t) => $t->string('third_party', 30)->nullable()->after('account_id'));
        }
        if (! Schema::hasColumn('suppliers', 'account_code')) {
            Schema::table('suppliers', fn (Blueprint $t) => $t->string('account_code', 30)->nullable()->after('tax_number'));
        }
    }

    public function down(): void
    {
        Schema::table('item_prices', fn (Blueprint $t) => $t->dropColumn('not_covered'));
        Schema::table('journal_lines', fn (Blueprint $t) => $t->dropColumn('third_party'));
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn('account_code'));
    }
};
