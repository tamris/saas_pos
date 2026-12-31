<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, ['owner', 'admin'], true)) {
            abort(403, 'Akses khusus Owner / Admin outlet.');
        }

        return $next($request);
    }
}
