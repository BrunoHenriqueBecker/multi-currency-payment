<?php

namespace Database\Factories;

use App\Models\PaymentRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRequest>
 */
class PaymentRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $currencies = ['BRL', 'USD', 'GBP', 'JPY', 'INR', 'AUD', 'CAD'];
        $currency = fake()->randomElement($currencies);

        // Simulated exchange rates to EUR
        $rates = [
            'BRL' => 0.17,
            'USD' => 0.92,
            'GBP' => 1.16,
            'JPY' => 0.0062,
            'INR' => 0.011,
            'AUD' => 0.61,
            'CAD' => 0.68,
        ];

        $amount = fake()->randomFloat(2, 100, 50000);
        $rate = $rates[$currency];

        return [
            'user_id' => User::factory(),
            'amount' => $amount,
            'currency' => $currency,
            'exchange_rate' => $rate,
            'exchange_rate_source' => 'api.exchangerate-api.com',
            'exchange_rate_timestamp' => now(),
            'amount_in_eur' => round($amount * $rate, 2),
            'status' => 'pending',
            'description' => fake()->sentence(),
            'approved_by' => null,
            'approved_at' => null,
        ];
    }

    /**
     * Indicate that the payment request is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_by' => User::factory()->finance(),
            'approved_at' => now(),
        ]);
    }

    /**
     * Indicate that the payment request is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'approved_by' => User::factory()->finance(),
            'approved_at' => now(),
        ]);
    }

    /**
     * Indicate that the payment request is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'expired',
            'created_at' => now()->subHours(49),
        ]);
    }
}
