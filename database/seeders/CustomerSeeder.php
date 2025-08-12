<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or update demo customers
        Customer::updateOrCreate(
            ['email' => 'john@example.com'],
            [
                'name' => 'John Doe',
                'balance' => 1000.00,
                'api_key' => 'demo_key_123',
            ]
        );

        Customer::updateOrCreate(
            ['email' => 'jane@example.com'],
            [
                'name' => 'Jane Smith',
                'balance' => 2500.50,
                'api_key' => 'demo_key_456',
            ]
        );

        Customer::updateOrCreate(
            ['email' => 'bob@example.com'],
            [
                'name' => 'Bob Johnson',
                'balance' => 750.25,
                'api_key' => 'demo_key_789',
            ]
        );
    }
}
