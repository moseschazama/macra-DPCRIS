<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort_unless($request->expectsJson(), 401);

            return redirect()->guest(route('login'));
        }

        foreach ($permissions as $permission) {
            abort_unless($user->hasPermission($permission), 403, 'You do not have permission for this action.');
        }

        return $next($request);
    }
}
