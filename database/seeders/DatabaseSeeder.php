<?php

namespace Database\Seeders;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create finance user
        $financeUser = User::factory()->create([
            'name' => 'Maria Silva',
            'email' => 'finance@buzzvel.com',
            'role' => 'finance',
            'country' => 'Portugal',
            'currency' => 'EUR',
        ]);

        // Create 5 employees in different countries with different currencies
        $employee1 = User::factory()->create([
            'name' => 'João Santos',
            'email' => 'joao@buzzvel.com',
            'role' => 'employee',
            'country' => 'Brazil',
            'currency' => 'BRL',
        ]);

        $employee2 = User::factory()->create([
            'name' => 'John Smith',
            'email' => 'john@buzzvel.com',
            'role' => 'employee',
            'country' => 'United States',
            'currency' => 'USD',
        ]);

        $employee3 = User::factory()->create([
            'name' => 'Emma Wilson',
            'email' => 'emma@buzzvel.com',
            'role' => 'employee',
            'country' => 'United Kingdom',
            'currency' => 'GBP',
        ]);

        $employee4 = User::factory()->create([
            'name' => 'Yuki Tanaka',
            'email' => 'yuki@buzzvel.com',
            'role' => 'employee',
            'country' => 'Japan',
            'currency' => 'JPY',
        ]);

        $employee5 = User::factory()->create([
            'name' => 'Priya Patel',
            'email' => 'priya@buzzvel.com',
            'role' => 'employee',
            'country' => 'India',
            'currency' => 'INR',
        ]);

        // Create sample payment requests
        PaymentRequest::factory()->create([
            'user_id' => $employee1->id,
            'amount' => 5000.00,
            'currency' => 'BRL',
            'exchange_rate' => 0.17,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => 850.00,
            'status' => 'pending',
            'description' => 'Office supplies and equipment for São Paulo office',
        ]);

        PaymentRequest::factory()->create([
            'user_id' => $employee2->id,
            'amount' => 2500.00,
            'currency' => 'USD',
            'exchange_rate' => 0.92,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => 2300.00,
            'status' => 'approved',
            'description' => 'Conference registration and travel expenses',
            'approved_by' => $financeUser->id,
            'approved_at' => now(),
        ]);

        PaymentRequest::factory()->create([
            'user_id' => $employee3->id,
            'amount' => 1200.00,
            'currency' => 'GBP',
            'exchange_rate' => 1.16,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => 1392.00,
            'status' => 'pending',
            'description' => 'Software licenses renewal',
        ]);

        PaymentRequest::factory()->create([
            'user_id' => $employee4->id,
            'amount' => 500000.00,
            'currency' => 'JPY',
            'exchange_rate' => 0.0062,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => 3100.00,
            'status' => 'rejected',
            'description' => 'Team building event in Tokyo',
            'approved_by' => $financeUser->id,
            'approved_at' => now(),
        ]);

        PaymentRequest::factory()->create([
            'user_id' => $employee5->id,
            'amount' => 75000.00,
            'currency' => 'INR',
            'exchange_rate' => 0.011,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => 825.00,
            'status' => 'pending',
            'description' => 'Client meeting travel expenses',
        ]);
    }
}
