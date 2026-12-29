<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort_unless($request->expectsJson(), 401);

            return redirect()->guest(route('login'));
        }

        if ($user->isMacra() && ! $request->session()->has('mfa_passed_at')) {
            if ($user->mfa_confirmed_at !== null && $user->mfa_secret !== null) {
                return redirect()->route('mfa.challenge');
            }

            return redirect()->route('mfa.setup');
        }

        return $next($request);
    }
}
