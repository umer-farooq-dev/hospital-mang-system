<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // receipt numbers carry the year (REC-2027-00001): the column becomes text
        if (Schema::hasColumn('receipts', 'receipt_number') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE receipts MODIFY receipt_number VARCHAR(30) NOT NULL');
        }
        // default prefixes, changeable in Settings > General
        foreach (\App\Utils\DocumentNumber::KINDS as $kind => [$prefix]) {
            DB::table('settings')->updateOrInsert(['key' => \App\Utils\DocumentNumber::settingKey($kind)], ['value' => DB::table('settings')->where('key', \App\Utils\DocumentNumber::settingKey($kind))->value('value') ?? $prefix]);
        }
    }

    public function down(): void
    {
        // numbers with the year cannot go back to integers
    }
};
