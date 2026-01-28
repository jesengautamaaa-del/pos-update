<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        
        // Debug: Log user role and allowed roles
        \Log::info('Role Check', [
            'user_role' => $user->role,
            'allowed_roles' => $roles,
            'user_id' => $user->id,
            'route' => $request->route() ? $request->route()->getName() : 'unknown'
        ]);
        
        if (!in_array($user->role, $roles)) {
            abort(403, 'Unauthorized action. Required roles: ' . implode(', ', $roles) . '. Your role: ' . $user->role);
        }

        return $next($request);
    }
}
