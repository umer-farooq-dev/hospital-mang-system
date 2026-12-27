<?php

namespace App\Utils;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The software access role of a staff account: any staff role (nurse, doctor, receptionist...) or a role
 * created in Rôles et permissions (Admission, Chef admission...). Moving to another staff role changes the
 * account's record (e.g. nurse -> doctor); a doctor who already has visits keeps his record.
 */
class AccessRole
{
    const OWNER_ROLES = [
        'App\Models\Doctor' => 'Doctor', 'App\Models\Patient' => 'Patient', 'App\Models\Nurse' => 'Nurse',
        'App\Models\Receptionist' => 'Receptionist', 'App\Models\Pharmacist' => 'Pharmacist',
        'App\Models\Accountant' => 'Accountant', 'App\Models\CaseHandler' => 'Case Manager',
        'App\Models\LabTechnician' => 'Lab Technician',
    ];

    /** Staff roles an account can move between (each one has its own record). */
    const STAFF_ROLES = [
        'Doctor' => \App\Models\Doctor::class, 'Nurse' => \App\Models\Nurse::class, 'Receptionist' => \App\Models\Receptionist::class,
        'Pharmacist' => \App\Models\Pharmacist::class, 'Accountant' => \App\Models\Accountant::class,
        'Lab Technician' => \App\Models\LabTechnician::class, 'Case Manager' => \App\Models\CaseHandler::class,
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
        // a staff account can become any other staff (nurse -> doctor...); admins and patients keep their kind
        $allowed = isset(self::STAFF_ROLES[$base]) ? array_keys(self::STAFF_ROLES) : [$base];

        return Department::where('is_active', 1)->orderBy('id')->get()
            ->filter(fn ($role) => in_array($role->name, $allowed, true) || ! in_array($role->name, $builtIn, true))
            ->values();
    }

    /**
     * Give the chosen role (ignored when empty, unchanged or not allowed for this account).
     * Becoming a doctor needs his service and speciality ($input: doctor_department_id, specialist, opd_charge).
     */
    public static function apply(User $user, $departmentId, array $input = []): void
    {
        if (! $departmentId) {
            return;
        }
        $role = self::options($user)->firstWhere('id', (int) $departmentId);
        if (! $role) {
            return;
        }
        $base = self::baseRole($user);
        if (isset(self::STAFF_ROLES[$role->name], self::STAFF_ROLES[$base ?? '']) && $role->name !== $base) {
            self::changeRecord($user, $role->name, $input);
            $user->refresh();
        }
        if ((int) $user->department_id !== (int) $role->id || ! $user->hasRole($role->name)) {
            $user->forceFill(['department_id' => $role->id])->save();
            $user->syncRoles([$role]);
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /** The account gets a record of the new kind; the old one is removed (a doctor with visits cannot leave). */
    private static function changeRecord(User $user, string $roleName, array $input): void
    {
        $class = self::STAFF_ROLES[$roleName];
        $data = ['user_id' => $user->id];
        if ($roleName === 'Doctor') {
            $values = validator($input, [
                'doctor_department_id' => 'required|integer|exists:doctor_departments,id',
                'specialist' => 'required|string|max:150',
                'opd_charge' => 'nullable|numeric|min:0',
            ], [], [
                'doctor_department_id' => __('messages.access_role.doctor_department'),
                'specialist' => __('messages.access_role.specialist'),
                'opd_charge' => __('messages.access_role.opd_charge'),
            ])->validate();
            $data += ['doctor_department_id' => (int) $values['doctor_department_id'], 'specialist' => trim($values['specialist'])];
        }
        $old = $user->owner_type && $user->owner_id ? $user->owner_type::find($user->owner_id) : null;
        if ($old instanceof \App\Models\Doctor && self::doctorHasHistory($old->id)) {
            throw ValidationException::withMessages(['access_role' => __('messages.access_role.doctor_has_history')]);
        }

        DB::transaction(function () use ($user, $class, $data, $old, $input, $roleName) {
            $record = $class::create($data);
            if ($roleName === 'Doctor' && filled($input['opd_charge'] ?? null)) {
                \App\Models\DoctorOPDCharge::create(['doctor_id' => $record->id, 'standard_charge' => (float) $input['opd_charge']]);
            }
            if ($old) {
                if ($old instanceof \App\Models\Doctor) {
                    \App\Models\DoctorOPDCharge::where('doctor_id', $old->id)->delete();
                }
                $old->delete();
            }
            $user->forceFill(['owner_type' => $class, 'owner_id' => $record->id])->save();
            \App\Models\AuditLog::create(['user_id' => auth()->id(), 'event' => 'role_change', 'auditable_type' => User::class, 'auditable_id' => $user->id,
                'old_values' => ['record' => $old ? class_basename($old) : null], 'new_values' => ['record' => class_basename($class)]]);
        });
    }

    /** A doctor already used on visits, stays, appointments or prescriptions keeps his record. */
    private static function doctorHasHistory(int $doctorId): bool
    {
        foreach (['opd_patient_departments', 'ipd_patient_departments', 'appointments', 'prescriptions', 'exam_requests'] as $table) {
            if (\Illuminate\Support\Facades\Schema::hasTable($table) && \Illuminate\Support\Facades\Schema::hasColumn($table, 'doctor_id')
                && DB::table($table)->where('doctor_id', $doctorId)->exists()) {
                return true;
            }
        }

        return false;
    }
}
