<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // who registered a consultation (the receptionist's day list, even when the insurer pays it all)
        if (! Schema::hasColumn('opd_patient_departments', 'created_by')) {
            Schema::table('opd_patient_departments', fn (Blueprint $table) => $table->unsignedBigInteger('created_by')->nullable()->index());
        }
        // "Factures des assurés" becomes its own module: receptionists print their day from it
        Artisan::call('permissions:sync');
        $table = config('permission.table_names.role_has_permissions');
        $claimsList = DB::table('permissions')->where('name', 'claims.list')->value('id');
        $mine = DB::table('permissions')->where('name', 'like', 'insured_bills.%')->pluck('id');
        if ($claimsList && $mine->isNotEmpty()) {
            // roles that could open the page before keep it
            foreach (DB::table($table)->where('permission_id', $claimsList)->pluck('role_id') as $roleId) {
                foreach ($mine as $permissionId) {
                    DB::table($table)->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasColumn('opd_patient_departments', 'created_by')) {
            Schema::table('opd_patient_departments', fn (Blueprint $table) => $table->dropColumn('created_by'));
        }
    }
};
