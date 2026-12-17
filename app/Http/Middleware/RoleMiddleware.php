<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle($request, Closure $next, ...$roles)
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'Unauthorized');
        }

        $roles = array_map('strtolower', $roles);
        $userRole = strtolower(trim((string) $user->role));

        if (!in_array($userRole, $roles, true)) {
            abort(403, 'Unauthorized — আপনি এই রুটে প্রবেশ করতে পারবেন না।');
        }

        return $next($request);
    }
}
