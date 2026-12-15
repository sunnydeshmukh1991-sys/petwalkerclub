<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $login = ['owner' => 'login', 'walker' => 'walker.login', 'admin' => 'admin.login'][$role] ?? 'login';

        if (! $user) {
            return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->guest(route($login));
        }
        if ($user->isBanned()) {
            if ($request->expectsJson()) {
                $user->currentAccessToken()?->delete();
                return response()->json(['message' => 'Your account has been suspended.'], 403);
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            return redirect()->route($login)->with('error', 'Your account has been suspended. Contact support.');
        }
        if ($user->role !== $role) {
            if ($request->expectsJson()) return response()->json(['message' => 'This account cannot use this section.'], 403);
            return redirect()->route(['owner' => 'owner.home', 'walker' => 'walker.home', 'admin' => 'admin.dashboard'][$user->role]);
        }
        return $next($request);
    }
}
