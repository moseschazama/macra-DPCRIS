<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort_unless($request->expectsJson(), 401);

            return redirect()->guest(route('login'));
        }

        abort_unless($user->status === 'active', 403, 'Your account is not active.');
        abort_unless($user->hasAnyRole($roles), 403, 'You do not have access to this area.');

        return $next($request);
    }
}
