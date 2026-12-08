<?php

use App\Models\Accountant;
use App\Models\CaseHandler;
use App\Models\LabTechnician;
use App\Models\Nurse;
use App\Models\Pharmacist;
use App\Models\Receptionist;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Staff accounts whose save stopped half-way (before the mail fix): the user exists with its department
     * but without its staff record and/or its role, so it is missing from its list and sees no menu.
     */
    public function up(): void
    {
        $models = [4 => Nurse::class, 5 => Receptionist::class, 6 => Pharmacist::class, 7 => Accountant::class,
            8 => CaseHandler::class, 9 => LabTechnician::class];
        User::whereIn('department_id', array_keys($models))->get()->each(function (User $user) use ($models) {
            $model = $models[$user->department_id];
            $staff = $model::firstOrCreate(['user_id' => $user->id]);
            if (! $user->owner_id || $user->owner_type !== $model) {
                $user->update(['owner_id' => $staff->id, 'owner_type' => $model]);
            }
            if ($user->roles()->doesntExist()) {
                $user->assignRole($user->department_id);
            }
        });
    }

    public function down(): void
    {
    }
};
