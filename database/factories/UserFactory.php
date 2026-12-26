<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'nik' => fake()->unique()->numerify('################'),
            'no_hp' => fake()->numerify('08##########'),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'kode_unik' => fake()->unique()->bothify('GT######'),
            'password_hash' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_PENDAKI,
            'jalur_id' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function petugas(?int $jalurId = null): static
    {
        return $this->state([
            'role' => User::ROLE_PETUGAS,
            'nik' => null,
            'jenis_kelamin' => null,
            'kode_unik' => null,
            'jalur_id' => $jalurId,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
