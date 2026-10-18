<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            throw new \RuntimeException(
                'ADMIN_PASSWORD must be set in the environment before seeding the admin user.'
            );
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        // is_admin is not mass-assignable on purpose; grant it explicitly.
        $user->forceFill(['is_admin' => true])->save();
    }
}
