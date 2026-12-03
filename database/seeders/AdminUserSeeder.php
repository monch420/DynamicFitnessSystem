<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = config('app.admin_password');
        if (! is_string($adminPassword) || trim($adminPassword) === '') {
            throw new RuntimeException('Set ADMIN_PASSWORD before running database seeding.');
        }

        User::updateOrCreate(
            ['email' => 'admin@dynamicworkout.com'],
            ['name' => 'Admin', 'password' => Hash::make($adminPassword)]
        );
    }
}
