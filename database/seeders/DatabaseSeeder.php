<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Create or update the admin user
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'balance' => 0.00, // Admin doesn't need balance
                'is_active' => true,
                'is_admin' => true,
            ]
        );

        // Create or update the test user
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'balance' => 10000.00,
                'is_active' => true,
                'is_admin' => false,
            ]
        );

        // Create additional test users for payments
        User::updateOrCreate(
            ['email' => 'john@example.com'],
            [
                'name' => 'John Doe',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'balance' => 5000.00,
                'is_active' => true,
                'is_admin' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'jane@example.com'],
            [
                'name' => 'Jane Smith',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'balance' => 7500.00,
                'is_active' => true,
                'is_admin' => false,
            ]
        );

        // Generate API keys for all users
        User::all()->each(function ($user) {
            if (!$user->api_key) {
                $user->generateApiKey();
            }
        });
    }
}
