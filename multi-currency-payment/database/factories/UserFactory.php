<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $countries = [
            ['country' => 'Brazil', 'currency' => 'BRL'],
            ['country' => 'United States', 'currency' => 'USD'],
            ['country' => 'United Kingdom', 'currency' => 'GBP'],
            ['country' => 'Japan', 'currency' => 'JPY'],
            ['country' => 'Portugal', 'currency' => 'EUR'],
            ['country' => 'India', 'currency' => 'INR'],
            ['country' => 'Australia', 'currency' => 'AUD'],
            ['country' => 'Canada', 'currency' => 'CAD'],
        ];

        $location = fake()->randomElement($countries);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'employee',
            'country' => $location['country'],
            'currency' => $location['currency'],
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user has a finance role.
     */
    public function finance(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'finance',
        ]);
    }
}
