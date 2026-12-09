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
    protected static ?string $password;

    /**
     * Generate a test user using UCPMS fields.
     */
    public function definition(): array
    {
        return [
            'ptj_id' => null,

            'staff_id' => 'TST' . fake()->unique()->numerify('#######'),

            'user_name' => fake()->name(),

            'email' => fake()->unique()->safeEmail(),

            'user_phone_number' => '01' . fake()->numerify('########'),

            'role' => 'Admin',

            'is_active' => true,

            'email_verified_at' => now(),

            'password' => static::$password ??= Hash::make('password'),

            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Create a user with an unverified email.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
