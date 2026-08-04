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
        return [
            'name' => fake()->name(),
            'uid' => fake()->unique()->bothify('user_########'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => fake()->randomElement(['requester', 'helper']),
            'preferred_locale' => 'ja',
            'residence_prefecture' => fake()->randomElement(['東京都', '大阪府', '神奈川県', '福岡県']),
            'languages' => fake()->randomElement(['日本語, 英語', '日本語, ベトナム語', '日本語, 簡体字中国語']),
            'bio' => fake()->paragraph(),
            'social_links' => [],
            'remember_token' => Str::random(10),
        ];
    }

    public function requester(): static
    {
        return $this->state(fn (array $attributes) => ['role' => 'requester']);
    }

    public function helper(): static
    {
        return $this->state(fn (array $attributes) => ['role' => 'helper']);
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
}
