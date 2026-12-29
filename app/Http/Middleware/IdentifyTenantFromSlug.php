<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantFromSlug
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenantParam = $request->route('tenant');

        $tenant = $tenantParam instanceof Tenant
            ? $tenantParam
            : Tenant::query()->where('slug', $tenantParam)->first();

        if (! $tenant) {
            abort(404, 'Kafe tidak ditemukan.');
        }

        $this->tenantContext->set($tenant);

        return $next($request);
    }
}
