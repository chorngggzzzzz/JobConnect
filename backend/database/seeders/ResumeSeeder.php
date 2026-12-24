<?php

namespace Database\Seeders;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Database\Seeder;

class ResumeSeeder extends Seeder
{
    public function run(): void
    {
        $seekers = User::where('role', User::ROLE_JOB_SEEKER)->orderBy('id')->get();

        foreach ($seekers as $seeker) {
            Resume::factory()->forUser($seeker)->create();
        }
    }
}