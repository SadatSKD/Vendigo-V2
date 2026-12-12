<?php

namespace App\Http\Middleware;

use App\Models\Replenisher;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Company-side pages only work once Vendigo has approved the company.
 * Applies to replenishers (their own company) and operators (their employer).
 */
class EnsureApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $company = match (true) {
            $user?->isReplenisher() => $user->ownedReplenisher,
            $user?->isOperator() => $user->replenisher,
            default => null,
        };

        if ($company instanceof Replenisher && $company->isApproved()) {
            return $next($request);
        }

        // Replenisher with no company yet, or one still pending/rejected/suspended.
        if ($user?->isReplenisher() && ! $request->routeIs('company.pending')) {
            return redirect()->route('company.pending');
        }

        abort(403, 'Your company is not approved yet.');
    }
}
