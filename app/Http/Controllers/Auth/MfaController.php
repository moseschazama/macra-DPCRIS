<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditLogger $audit,
    ) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isMacra(), 403);

        if ($request->session()->has('mfa_passed_at')) {
            return redirect()->route('dashboard');
        }

        if ($user->mfa_confirmed_at === null || $user->mfa_secret === null) {
            return redirect()->route('mfa.setup');
        }

        return view('auth.mfa_challenge', ['email' => $user->email]);
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isMacra(), 403);
        abort_if($user->mfa_secret === null, 422);

        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $step = $this->totp->verify((string) $user->mfa_secret, $data['code'], $user->mfa_last_used_step);

        if ($step === null) {
            throw ValidationException::withMessages([
                'code' => 'The authentication code is invalid, expired or already used.',
            ]);
        }

        $user->forceFill(['mfa_last_used_step' => $step])->save();
        $request->session()->put('mfa_passed_at', now()->timestamp);
        $request->session()->regenerate();

        $this->audit->log('auth.mfa_passed', $user, [], $user->id, 'user', $user->name);

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->intended(route($user->homeRouteName()));
    }

    public function setup(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isMacra(), 403);

        if ($user->mfa_confirmed_at !== null && $user->mfa_secret !== null && $request->session()->has('mfa_passed_at')) {
            return view('auth.mfa_setup', [
                'secret' => $user->mfa_secret,
                'otpauth' => $this->totp->otpauthUrl((string) $user->mfa_secret, (string) $user->email),
                'enrolled' => true,
            ]);
        }

        if ($user->mfa_secret === null) {
            $user->forceFill(['mfa_secret' => $this->totp->generateSecret()])->save();
        }

        return view('auth.mfa_setup', [
            'secret' => $user->mfa_secret,
            'otpauth' => $this->totp->otpauthUrl((string) $user->mfa_secret, (string) $user->email),
            'enrolled' => false,
        ]);
    }

    public function confirmSetup(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isMacra(), 403);
        abort_if($user->mfa_secret === null, 422);

        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $step = $this->totp->verify((string) $user->mfa_secret, $data['code'], $user->mfa_last_used_step);

        if ($step === null) {
            throw ValidationException::withMessages([
                'code' => 'The authentication code is invalid or already used. Check that your device clock is correct.',
            ]);
        }

        $user->forceFill([
            'mfa_confirmed_at' => $user->mfa_confirmed_at ?? now(),
            'mfa_last_used_step' => $step,
        ])->save();

        $request->session()->put('mfa_passed_at', now()->timestamp);
        $request->session()->regenerate();

        $this->audit->log('auth.mfa_enrolled', $user, [], $user->id, 'user', $user->name);

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        return redirect()->route($user->homeRouteName());
    }
}
