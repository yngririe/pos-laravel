<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * POS pages (ordering, orders, served, settings, statistics, profile) belong to a
 * branch, so only an admin or a cashier may use them. A superadmin (no business, no
 * branch) is sent to /super and an owner (a business, no branch) to /owner. Any other
 * role is refused, so a new role never gains branch access by accident.
 */
class EnsureBranchStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->hasBranch()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
            }

            if ($user->isSuperadmin()) {
                return redirect()->route('super.dashboard');
            }
            if ($user->isOwner()) {
                return redirect()->route('owner.dashboard');
            }

            abort(403, 'This account has no branch screens.');
        }

        return $next($request);
    }
}
