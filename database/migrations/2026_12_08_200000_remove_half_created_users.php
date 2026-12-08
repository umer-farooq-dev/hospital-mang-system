<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Accounts left half-created when the verification mail failed: no owner record and no role,
     * so nobody can use them, but their e-mail blocks creating the account again.
     */
    public function up(): void
    {
        User::whereNull('owner_id')->whereDoesntHave('roles')->whereNull('email_verified_at')
            ->get()->each(fn (User $user) => $user->forceDelete());
    }

    public function down(): void
    {
    }
};
