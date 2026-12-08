<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a business owner may enter the /owner area. A superadmin is sent to /super; anyone
 * else goes back to the POS.
 */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isOwner()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
            }

            return redirect()->route($user && $user->isSuperadmin() ? 'super.dashboard' : 'home');
        }

        return $next($request);
    }
}
