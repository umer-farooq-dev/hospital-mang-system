<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Line adjustments of a stay bill made by the head of admission (the insurer refuses an act, agrees another price):
 * a line removed, repriced or left to the patient, and lines added by hand. The computed lines stay untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ipd_bill_adjustments')) {
            return;
        }
        Schema::create('ipd_bill_adjustments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ipd_patient_department_id')->index();
            $table->string('line_key', 80)->nullable(); // null = a line added by hand
            $table->boolean('removed')->default(false);
            $table->decimal('amount', 14, 2)->nullable();
            $table->boolean('not_covered')->default(false);
            $table->string('description')->nullable();
            $table->string('reason', 500)->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->timestamps();
            $table->unique(['ipd_patient_department_id', 'line_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ipd_bill_adjustments');
    }
};
