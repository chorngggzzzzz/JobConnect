<?php

namespace Database\Factories;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resume>
 */
class ResumeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->jobSeeker(),
            'original_name' => 'Resume.pdf',
            'file_path' => 'resumes/seeded/'.fake()->unique()->numerify('resume-########').'.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(80_000, 900_000),
            'is_primary' => true,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
            'original_name' => str_replace(' ', '_', $user->name).'_Resume.pdf',
            'file_path' => 'resumes/seeded/user-'.$user->id.'.pdf',
        ]);
    }
}