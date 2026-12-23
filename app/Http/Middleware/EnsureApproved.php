<?php

namespace App\Http\Middleware;

use App\Models\Distributor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Company-side pages only work once Vendigo has approved the company.
 * Applies to distributors (their own company) and operators (their employer).
 */
class EnsureApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $company = match (true) {
            $user?->isDistributor() => $user->ownedDistributor,
            $user?->isOperator() => $user->distributor,
            default => null,
        };

        if ($company instanceof Distributor && $company->isApproved()) {
            return $next($request);
        }

        // Distributor with no company yet, or one still pending/rejected/suspended.
        if ($user?->isDistributor() && ! $request->routeIs('company.pending')) {
            return redirect()->route('company.pending');
        }

        abort(403, 'Your company is not approved yet.');
    }
}
