<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $publishedJobIds = JobPosting::where('status', JobPosting::STATUS_PUBLISHED)->pluck('id')->all();

        $coverLetters = [
            'Dear Hiring Manager, I am excited to apply for this role. My background matches your requirements and I would welcome the chance to discuss how I can contribute.',
            'Hello, I have followed your company for some time and would love to join the team. Please find my resume attached.',
            'I am a motivated professional looking for my next challenge. I believe my skills and attitude would be a good fit for this position.',
            'Thank you for considering my application. I am keen to learn, work hard and grow with your organisation.',
        ];

        // Repeated values make common statuses more likely than rare ones.
        $statuses = [
            Application::STATUS_PENDING, Application::STATUS_PENDING, Application::STATUS_PENDING,
            Application::STATUS_REVIEWED, Application::STATUS_REVIEWED,
            Application::STATUS_SHORTLISTED,
            Application::STATUS_INTERVIEW,
            Application::STATUS_REJECTED, Application::STATUS_REJECTED,
            Application::STATUS_HIRED,
            Application::STATUS_WITHDRAWN,
        ];

        $seekers = User::where('role', User::ROLE_JOB_SEEKER)->with('resumes')->orderBy('id')->get();

        foreach ($seekers as $seeker) {
            $jobIds = fake()->randomElements($publishedJobIds, fake()->numberBetween(2, 4), false);

            foreach ($jobIds as $jobId) {
                $application = $seeker->applications()->create([
                    'job_id' => $jobId,
                    'resume_id' => $seeker->resumes->first()?->id,
                    'cover_letter' => fake()->boolean(80) ? fake()->randomElement($coverLetters) : null,
                ]);

                $status = fake()->randomElement($statuses);
                $appliedAt = now()->subDays(fake()->numberBetween(1, 25));

                // Status is not mass-assignable on purpose, so it is forced here.
                $application->forceFill([
                    'status' => $status,
                    'status_changed_at' => $status === Application::STATUS_PENDING
                        ? null
                        : $appliedAt->copy()->addDays(fake()->numberBetween(1, 3)),
                    'created_at' => $appliedAt,
                    'updated_at' => $appliedAt,
                ])->save();
            }
        }
    }
}