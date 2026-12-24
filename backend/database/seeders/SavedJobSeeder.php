<?php

namespace Database\Seeders;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Seeder;

class SavedJobSeeder extends Seeder
{
    public function run(): void
    {
        $publishedJobIds = JobPosting::where('status', JobPosting::STATUS_PUBLISHED)->pluck('id')->all();

        $seekers = User::where('role', User::ROLE_JOB_SEEKER)->orderBy('id')->get();

        foreach ($seekers as $seeker) {
            $jobIds = fake()->randomElements($publishedJobIds, fake()->numberBetween(2, 5), false);

            $seeker->savedJobs()->syncWithoutDetaching($jobIds);
        }
    }
}