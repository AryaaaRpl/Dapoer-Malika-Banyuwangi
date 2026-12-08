<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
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
    public static function isAuthorized(?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (app()->environment('local')) {
            $configuredEmail = config('admin.dev_admin_email');
            $normalizedAllowed = is_string($configuredEmail)
                ? mb_strtolower(trim($configuredEmail))
                : '';
            $normalizedUserEmail = mb_strtolower(trim((string) ($user->email ?? '')));

            return $normalizedAllowed !== '' && hash_equals($normalizedAllowed, $normalizedUserEmail);
        }

        return false;
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::isAuthorized($request->user())) {
            return $next($request);
        }

        // OQ-006 is unresolved: keep non-local environments and non-matching users fail-closed (403).
        abort(403, 'Akses admin belum tersedia karena otorisasi administrator belum ditetapkan.');
    }
}
