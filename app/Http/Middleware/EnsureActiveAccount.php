<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs the user out as soon as their account or branch is disabled, so a
 * deactivation takes effect on the next request and not only at the next login.
 */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $error = $request->user()?->signInError();

        if ($error) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $error], 401);
            }
            return redirect()->route('login')->with('login_error', $error);
        }

        return $next($request);
    }
}
