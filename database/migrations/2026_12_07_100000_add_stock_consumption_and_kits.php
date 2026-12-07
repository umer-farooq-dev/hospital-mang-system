<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Goods used by a hospital service (gloves...), and kits: a named list of products issued in one go. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfers', fn (Blueprint $table) => $table->unsignedInteger('service')->nullable()->after('supplier_id'));
        Schema::create('stock_kits', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('note', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('stock_kit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_kit_id')->constrained('stock_kits')->cascadeOnDelete();
            $table->unsignedBigInteger('medicine_id');
            $table->unsignedInteger('quantity');
        });
        $now = now();
        foreach (['lab', 'medicine', 'endoscopy', 'paediatrics', 'neonatology', 'gynaecology', 'surgery', 'dental', 'anaesthesia', 'radiology', 'maintenance', 'admissions', 'hr', 'accounting'] as $i => $key) {
            DB::table('master_list_items')->insertOrIgnore(['type' => 'hospital_service', 'code' => $i + 1, 'name' => __('messages.stock.lists.hospital_service.'.$key),
                'lang_key' => 'messages.stock.lists.hospital_service.'.$key, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        DB::table('master_list_items')->where('type', 'hospital_service')->delete();
        Schema::dropIfExists('stock_kit_items');
        Schema::dropIfExists('stock_kits');
        Schema::table('stock_transfers', fn (Blueprint $table) => $table->dropColumn('service'));
    }
};
