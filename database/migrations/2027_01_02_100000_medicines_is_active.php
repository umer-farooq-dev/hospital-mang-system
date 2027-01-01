<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A product can be switched off instead of deleted: it keeps its history but leaves the pickers and searches. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('medicines', 'is_active')) {
            Schema::table('medicines', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('usage')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('medicines', 'is_active')) {
            Schema::table('medicines', fn (Blueprint $table) => $table->dropColumn('is_active'));
        }
    }
};
