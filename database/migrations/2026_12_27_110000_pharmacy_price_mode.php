<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

// A pharmacy bill is priced "au comptant" or "en prise en charge" (chosen on the bill, from the patient's payer by default).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_bills', function (Blueprint $table) {
            $table->string('price_mode', 10)->nullable()->after('store_id');
        });
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        Schema::table('medicine_bills', function (Blueprint $table) {
            $table->dropColumn('price_mode');
        });
    }
};
