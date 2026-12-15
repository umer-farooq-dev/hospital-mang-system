<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Advances and cautions store the patient's id (patients table), but the original key pointed at users,
 * so saving one failed whenever no user had that same id. That wrong key is removed (patients.id is an
 * int and this column a bigint, so MySQL cannot link them; the model's patient() relation stays).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        $keys = collect(DB::select("SELECT CONSTRAINT_NAME AS name, REFERENCED_TABLE_NAME AS ref FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'advanced_payments' AND COLUMN_NAME = 'patient_id' AND REFERENCED_TABLE_NAME IS NOT NULL"));
        Schema::table('advanced_payments', function (Blueprint $table) use ($keys) {
            foreach ($keys->where('ref', 'users') as $key) {
                $table->dropForeign($key->name);
            }
        });
    }

    public function down(): void
    {
    }
};
