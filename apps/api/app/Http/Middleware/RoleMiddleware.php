<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        abort_unless($request->user() && collect($roles)->contains(fn ($role) => $request->user()->hasRole($role)), 403, 'You do not have permission to perform this action.');
        return $next($request);
    }
}
