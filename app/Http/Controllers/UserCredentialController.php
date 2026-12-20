<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Login slips for the staff: a temporary password per user, printed once, changed at the first login. */
class UserCredentialController extends AppBaseController
{
    // letters and digits that cannot be confused when read on paper (no 0/o, 1/l/i)
    const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    const FORMATS = ['random', 'name_digits', 'name_123'];

    public function index(Request $request)
    {
        $roles = Department::where('is_active', 1)->where('name', '!=', 'Patient')->orderBy('id')->get();
        $roleId = (int) $request->input('role');
        $search = trim((string) $request->input('search'));
        $users = User::with('department')->where('status', 1)
            ->whereHas('department', fn ($q) => $q->where('name', '!=', 'Patient'))
            ->where('id', '!=', Auth::id())
            ->when($roleId, fn ($q) => $q->where('department_id', $roleId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('first_name', 'like', "%$search%")
                ->orWhere('last_name', 'like', "%$search%")->orWhere('email', 'like', "%$search%")))
            ->orderBy('department_id')->orderBy('first_name')->orderBy('last_name')->get();

        return view('credentials.index', compact('roles', 'users', 'roleId', 'search'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate(['users' => 'required|array|min:1', 'users.*' => 'integer', 'format' => 'nullable|in:'.implode(',', self::FORMATS)]);
        $format = $data['format'] ?? 'random';
        $mustChange = $request->boolean('must_change');
        $users = User::with('department')->whereIn('id', $data['users'])->where('id', '!=', Auth::id())
            ->whereHas('department', fn ($q) => $q->where('name', '!=', 'Patient'))
            ->orderBy('department_id')->orderBy('first_name')->get();
        $slips = [];
        DB::transaction(function () use ($users, $format, $mustChange, &$slips) {
            foreach ($users as $user) {
                $password = self::passwordFor($user, $format);
                $user->forceFill(['password' => Hash::make($password), 'must_change_password' => $mustChange])->save();
                $slips[] = ['name' => trim($user->first_name.' '.$user->last_name), 'role' => $user->department->display_name ?? '',
                    'email' => $user->email, 'password' => $password];
            }
        });

        return response()->view('credentials.slips', ['slips' => $slips, 'mustChange' => $mustChange, 'url' => rtrim(config('app.url'), '/').'/login'])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Temporary password in the format the admin chose (always changed at the first login). */
    public static function passwordFor(User $user, string $format): string
    {
        $name = strtolower((string) \Illuminate\Support\Str::ascii(strtok(trim((string) $user->first_name), ' ') ?: ''));
        $name = preg_replace('/[^a-z]/', '', $name) ?: 'suka';

        return match ($format) {
            'name_digits' => $name.random_int(100, 999),
            'name_123' => $name.'123',
            default => self::password(),
        };
    }

    public static function password(int $length = 8): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }
}
