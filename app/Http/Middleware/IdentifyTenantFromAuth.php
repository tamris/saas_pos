<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantFromAuth
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->tenant_id === null) {
            abort(403, 'Tenant context tidak ditemukan untuk pengguna ini.');
        }

        // Enforce email OTP verification on web routes for unverified owners
        if (! $request->expectsJson() && ! $request->is('api/*') && is_null($user->email_verified_at)) {
            return redirect()->route('verification.otp.notice');
        }

        $tenant = $user->tenant;

        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan.');
        }

        $this->tenantContext->set($tenant);

        return $next($request);
    }
}
