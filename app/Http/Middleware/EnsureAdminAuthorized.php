<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces the admin authorization boundary while OQ-006 (admin role/policy)
 * remains unresolved.
 *
 * In `local` environments only, permits access exclusively for the single
 * explicitly configured `config('admin.dev_admin_email')` account.
 * Outside `local` (or when unconfigured / mismatched), remains fail-closed (HTTP 403).
 */
class EnsureAdminAuthorized
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        if (app()->environment('local')) {
            $configuredEmail = config('admin.dev_admin_email');
            $normalizedAllowed = is_string($configuredEmail)
                ? mb_strtolower(trim($configuredEmail))
                : '';
            $normalizedUserEmail = mb_strtolower(trim((string) $user->email));

            if ($normalizedAllowed !== '' && hash_equals($normalizedAllowed, $normalizedUserEmail)) {
                return $next($request);
            }
        }

        // OQ-006 is unresolved: keep non-local environments and non-matching users fail-closed (403).
        abort(403, 'Akses admin belum tersedia karena otorisasi administrator belum ditetapkan.');
    }
}
