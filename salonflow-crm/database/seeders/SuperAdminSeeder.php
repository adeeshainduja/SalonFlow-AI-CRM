<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'superadmin@salonflow.internal');
        $password = env('SUPER_ADMIN_PASSWORD', 'AdminSecurePass!2026');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Platform Super Admin',
                'password' => Hash::make($password),
                'phone' => '+15550000001',
                'status' => 'active',
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
