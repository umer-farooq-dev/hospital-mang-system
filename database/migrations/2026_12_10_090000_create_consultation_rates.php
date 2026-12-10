<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Consultation rates (Price lists screen): a fixed consultation price by service, patient age,
 * days and hours, and the clinic's public holidays. The first matching rate wins.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedInteger('doctor_department_id')->nullable(); // empty = every service
            $table->unsignedSmallInteger('age_min')->nullable();         // years, inclusive
            $table->unsignedSmallInteger('age_max')->nullable();         // years, inclusive
            $table->string('days', 20)->nullable();                      // ISO days 1-7; empty = every day
            $table->boolean('holidays')->default(false);                 // also on public holidays
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('public_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 100)->nullable();
            $table->timestamps();
        });

        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
        Schema::dropIfExists('consultation_rates');
    }
};
