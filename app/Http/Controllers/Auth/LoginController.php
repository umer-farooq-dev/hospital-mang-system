<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Laracasts\Flash\Flash;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();
        App::setLocale(checkLanguageSession());
        $this->clearLoginAttempts($request);

        $user = getLoggedInUser();

        if ($user->email_verified_at == null && ! \App\Models\Patient::registrationSettings()['email_verification']) {
            // e-mail confirmation not required (Settings > Reception): the account is confirmed at its first login
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        if ($user->email_verified_at == null) {
            auth()->logout();
            Flash::error(__('messages.verification.verify_your_email_address'));
            return redirect('login');
        }

        if ($user->enable_two_factor_authentication) {
            session(['2fa:user:id' => $user->id]);
            auth()->logout();
            return redirect()->route('2fa.verify');
        }

        if ($request->user()->hasRole('Admin')) {
            $this->redirectTo = 'dashboard';
        } else {
            if ($request->user()->hasRole(['Receptionist'])) {
                $this->redirectTo = 'reception-desk';
            } elseif ($request->user()->hasRole(['Doctor', 'Case Manager', 'Lab Technician', 'Pharmacist'])) {
                $this->redirectTo = 'employee/doctor';
            } elseif ($request->user()->hasRole(['Patient'])) {
                $this->redirectTo = 'patient-dashboard';
            } elseif ($request->user()->hasRole(['Nurse'])) {
                $this->redirectTo = 'bed-types';
            } elseif ($request->user()->hasRole(['Accountant'])) {
                $this->redirectTo = 'accounts';
            } else {
                // Custom role: first page its permissions allow (falls back to the notice board).
                $this->redirectTo = redirectToDashboard();
            }
        }

      if (! isset($request->remember)) {
            return $this->authenticated($request, $this->guard()->user())
                ?: redirect()->intended($this->redirectPath())
                ->withCookie(Cookie::forget('email'))
                ->withCookie(Cookie::forget('password'))
                ->withCookie(Cookie::forget('remember'));
        }

        return $this->authenticated($request, $this->guard()->user())
            ?: redirect()->intended($this->redirectPath())
            ->withCookie(Cookie::make('email', $request->email, 3600))
            ->withCookie(Cookie::make('password', $request->password, 3600))
            ->withCookie(Cookie::make('remember', 1, 3600));
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        App::setLocale(checkLanguageSession());
        throw ValidationException::withMessages([
            'email' => __('auth.failed'),
        ]);
    }

    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($response = $this->loggedOut($request)) {
            return $response;
        }

        return $request->wantsJson()
            ? new JsonResponse([], 204)
            : redirect('/login');
    }
}
