<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@takkasirin.com'],
            [
                'tenant_id' => null,
                'name' => 'Super Admin',
                'password' => 'password',
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );
    }
}
