<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantContext->get();

        if (! $tenant || ! $tenant->isActive()) {
            if ($request->user() && ! $request->expectsJson() && ! $request->routeIs('app.billing')) {
                return redirect()->route('app.billing');
            }

            abort(403, 'Langganan kafe tidak aktif atau telah berakhir.');
        }

        return $next($request);
    }
}
