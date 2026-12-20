<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laracasts\Flash\Flash;

/** The page where a user with a temporary password chooses his own. */
class FirstPasswordController extends AppBaseController
{
    public function show()
    {
        if (! Auth::user()->must_change_password) {
            return redirect('/');
        }

        return view('credentials.first_password');
    }

    public function update(Request $request)
    {
        $request->validate(['password' => 'required|string|min:8|confirmed'], [
            'password.min' => __('messages.user.validate_min_character_password'),
            'password.confirmed' => __('messages.user.validate_confirm_password'),
        ]);
        $user = Auth::user();
        if (Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => __('messages.credentials.same_as_temporary')]);
        }
        $user->forceFill(['password' => Hash::make($request->input('password')), 'must_change_password' => false])->save();
        Flash::success(__('messages.credentials.password_saved'));

        return redirect('/');
    }
}
