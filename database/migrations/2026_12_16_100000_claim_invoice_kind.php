<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Insurer invoices are either for care (consultations, exams, pharmacy) or for hospital stays, never both. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_invoices', function (Blueprint $table) {
            $table->string('kind', 10)->default('care')->after('billing_option')->index();
        });
        DB::table('claim_invoices')->whereIn('id', DB::table('claim_lines')->where('source_type', 'ipd_bill')->select('claim_invoice_id'))->update(['kind' => 'stay']);
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('claim_invoices', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
