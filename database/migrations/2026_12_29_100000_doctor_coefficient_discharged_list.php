<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a doctor's coefficient on intervention acts (e.g. 3: an act of 75 000 billed 225 000, quantity 1)
        Schema::table('doctor_fee_plans', fn (Blueprint $table) => $table->decimal('act_coefficient', 6, 2)->default(1)->after('rate'));
        // tariff categories whose acts follow the doctor's coefficient
        Schema::table('charge_categories', fn (Blueprint $table) => $table->boolean('doctor_coefficient')->default(false));
        // the coefficient an act was billed with
        Schema::table('exam_order_items', fn (Blueprint $table) => $table->decimal('coefficient', 6, 2)->default(1)->after('quantity'));
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('exam_order_items', fn (Blueprint $table) => $table->dropColumn('coefficient'));
        Schema::table('charge_categories', fn (Blueprint $table) => $table->dropColumn('doctor_coefficient'));
        Schema::table('doctor_fee_plans', fn (Blueprint $table) => $table->dropColumn('act_coefficient'));
    }
};
