<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INITIAL_SUPER_ADMIN_EMAIL', env('SUPER_ADMIN_EMAIL', 'Admin@1234.com'));
        $password = env('INITIAL_SUPER_ADMIN_PASSWORD', env('SUPER_ADMIN_PASSWORD', 'Ironman@123'));

        $existing = User::where('email', $email)->orWhere('is_super_admin', true)->first();

        if (!$existing) {
            $user = User::create([
                'name' => 'Platform Super Admin',
                'email' => $email,
                'password' => Hash::make($password),
                'phone' => '+1 (555) 010-0000',
                'status' => 'active',
                'is_super_admin' => true,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
