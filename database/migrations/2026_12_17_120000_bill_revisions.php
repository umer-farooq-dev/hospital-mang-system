<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Reasons kept when an issued bill is changed: a hospital bill reopened to add or remove items
 * (for instance after an insurer refused it) and an insurer invoice cancelled.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bill_revisions')) {
            Schema::create('bill_revisions', function (Blueprint $table) {
                $table->id();
                $table->string('subject_type', 30);
                $table->unsignedBigInteger('subject_id');
                $table->string('action', 20);
                $table->text('reason')->nullable();
                $table->decimal('amount_before', 16, 2)->nullable();
                $table->decimal('amount_after', 16, 2)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->dateTime('closed_at')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id']);
            });
        }
        if (! Schema::hasColumn('claim_invoices', 'cancel_reason')) {
            Schema::table('claim_invoices', fn (Blueprint $table) => $table->text('cancel_reason')->nullable()->after('cancelled_at'));
        }
        Artisan::call('permissions:sync'); // "Modify bill" (ipd_bills.edit)
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_revisions');
        if (Schema::hasColumn('claim_invoices', 'cancel_reason')) {
            Schema::table('claim_invoices', fn (Blueprint $table) => $table->dropColumn('cancel_reason'));
        }
    }
};
