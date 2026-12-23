<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A goods receipt typed by the stock clerk waits for the pharmacist's validation before its products enter
// the stock (Dépôts > Paramètres: 'Validation des entrées'). Receipts already saved stay validated.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_medicines', 'validated_at')) {
            Schema::table('purchase_medicines', function (Blueprint $table) {
                $table->timestamp('validated_at')->nullable();
                $table->unsignedBigInteger('validated_by')->nullable();
            });
            DB::table('purchase_medicines')->update(['validated_at' => DB::raw('created_at')]);
        }
        if (! DB::table('settings')->where('key', 'stock_entry_validation')->exists()) {
            DB::table('settings')->insert(['key' => 'stock_entry_validation', 'value' => '1', 'created_at' => now(), 'updated_at' => now()]);
        }
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_medicines', 'validated_at')) {
            Schema::table('purchase_medicines', fn (Blueprint $table) => $table->dropColumn(['validated_at', 'validated_by']));
        }
    }
};
