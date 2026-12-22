<?php

namespace App\Utils;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The software access role of a staff account. An account keeps its record (receptionist, nurse...)
 * and can switch between its own built-in role and any role created in Rôles et permissions
 * (Admission, Chef admission...). Switching to another built-in role would need another record.
 */
class AccessRole
{
    const OWNER_ROLES = [
        'App\Models\Doctor' => 'Doctor', 'App\Models\Patient' => 'Patient', 'App\Models\Nurse' => 'Nurse',
        'App\Models\Receptionist' => 'Receptionist', 'App\Models\Pharmacist' => 'Pharmacist',
        'App\Models\Accountant' => 'Accountant', 'App\Models\CaseHandler' => 'Case Manager',
        'App\Models\LabTechnician' => 'Lab Technician',
    ];

    /** Built-in role that matches the account's record (null: no record, e.g. an admin or a custom-role user). */
    public static function baseRole(User $user): ?string
    {
        return self::OWNER_ROLES[$user->owner_type] ?? null;
    }

    public static function options(User $user): Collection
    {
        $base = self::baseRole($user) ?? 'Admin';
        $builtIn = RouteAccess::builtInRoles();

        return Department::where('is_active', 1)->orderBy('id')->get()
            ->filter(fn ($role) => $role->name === $base || ! in_array($role->name, $builtIn, true))
            ->values();
    }

    /** Give the chosen role (ignored when empty, unchanged or not allowed for this account). */
    public static function apply(User $user, $departmentId): void
    {
        if (! $departmentId) {
            return;
        }
        $role = self::options($user)->firstWhere('id', (int) $departmentId);
        if (! $role) {
            return;
        }
        if ((int) $user->department_id !== (int) $role->id || ! $user->hasRole($role->name)) {
            $user->forceFill(['department_id' => $role->id])->save();
            $user->syncRoles([$role]);
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }
}
