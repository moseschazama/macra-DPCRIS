<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'status' => 'active',
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active account.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('mfa_passed_at');

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->log('auth.login', $user, [
            'role' => $user->primaryRole()?->value,
        ], $user->id, 'user', $user->name);

        if ($user->isMacra()) {
            if ($user->mfa_confirmed_at === null || $user->mfa_secret === null) {
                return redirect()->route('mfa.setup');
            }

            return redirect()->route('mfa.challenge');
        }

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->intended(route($user->homeRouteName()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->audit->log('auth.logout', $user, [], $user->id, 'user', $user->name);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function dashboard(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->route($user->homeRouteName());
    }
}
