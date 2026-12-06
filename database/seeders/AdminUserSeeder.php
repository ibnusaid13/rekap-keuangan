<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('auth.owner.email');
        $password = config('auth.owner.password');

        if (blank($email) || blank($password)) {
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('auth.owner.name', 'Ibnu Said'),
                'password' => $password,
            ]
        );
    }
}
