<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@example.com',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123'),
            'role' => User::ROLE_JOB_SEEKER,
            'status' => User::STATUS_ACTIVE,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_ADMIN]);
    }

    public function employer(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_EMPLOYER]);
    }

    public function jobSeeker(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_JOB_SEEKER]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_SUSPENDED]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}