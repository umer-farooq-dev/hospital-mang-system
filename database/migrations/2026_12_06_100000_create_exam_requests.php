<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/** Exams the doctor writes during the consultation; the desk prices them with the patient's insurance and takes the payment. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->unsignedInteger('patient_id')->index();
            $table->unsignedBigInteger('doctor_id')->nullable();
            $table->unsignedBigInteger('opd_patient_department_id')->nullable()->index();
            $table->json('tests')->nullable();           // chosen in the catalogue, "pathology_test:12"
            $table->json('placed_tests')->nullable();    // those already taken to the cashier
            $table->text('outside_exams')->nullable();   // exams done elsewhere, free text
            $table->text('clinical_info')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_requests');
    }
};
