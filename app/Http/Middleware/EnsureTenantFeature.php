<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $tenant = current_tenant();

        if (! $tenant || ! $tenant->hasFeature($feature)) {
            if ($request->expectsJson()) {
                abort(403, 'Fitur ini tidak tersedia pada paket langganan Anda.');
            }

            return redirect()->route('app.billing')
                ->with('error', 'Fitur ini hanya tersedia di paket Pro ke atas. Silakan upgrade paket Anda untuk membuka akses.');
        }

        return $next($request);
    }
}
