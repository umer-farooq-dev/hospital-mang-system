<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Staff credentials: a user given a temporary password must choose his own at the next login.
// Also links staff accounts to their record (doctor, nurse...) when the link is missing.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'must_change_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('must_change_password')->default(false)->after('password');
            });
        }
        $models = ['doctors' => 'App\\Models\\Doctor', 'nurses' => 'App\\Models\\Nurse', 'receptionists' => 'App\\Models\\Receptionist',
            'pharmacists' => 'App\\Models\\Pharmacist', 'accountants' => 'App\\Models\\Accountant', 'lab_technicians' => 'App\\Models\\LabTechnician'];
        foreach ($models as $table => $class) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'user_id')) {
                continue;
            }
            foreach (DB::table($table)->whereNotNull('user_id')->get(['id', 'user_id']) as $row) {
                DB::table('users')->where('id', $row->user_id)->whereNull('owner_id')
                    ->update(['owner_id' => $row->id, 'owner_type' => $class]);
            }
        }
        Artisan::call('permissions:sync');
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'must_change_password')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
        }
    }
};
