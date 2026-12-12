<?php

namespace Database\Factories;

use App\Modules\Access\Enums\Role;
use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Creating a user needs an organization context (BelongsToOrganization); tests set it.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('dogru-parola-123'),
            'role' => Role::Owner,
        ];
    }
}
