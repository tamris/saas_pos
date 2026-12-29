<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function get(): ?Tenant
    {
        if ($this->tenant !== null) {
            return $this->tenant;
        }

        $user = Auth::user();
        if ($user && $user->tenant_id !== null) {
            return $user->tenant;
        }

        return null;
    }

    public function id(): ?int
    {
        if ($this->tenant !== null) {
            return $this->tenant->id;
        }

        $user = Auth::user();
        if ($user && $user->tenant_id !== null) {
            return (int) $user->tenant_id;
        }

        return null;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }
}
