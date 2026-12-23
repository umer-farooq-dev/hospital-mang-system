<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The pharmacy does not use brands: the module is switched off (Paramètres des modules can switch it on again).
return new class extends Migration
{
    public function up(): void
    {
        DB::table('modules')->where('name', 'Medicine Brands')->update(['is_active' => false]);
    }

    public function down(): void
    {
        DB::table('modules')->where('name', 'Medicine Brands')->update(['is_active' => true]);
    }
};
