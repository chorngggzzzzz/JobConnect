<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;

class JobPostingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $companies = Company::orderBy('id')->get()->values();
        $categories = JobCategory::pluck('id', 'slug');

        foreach ($this->jobs() as $row) {
            [$companyNo, $category, $title, $type, $level, $remote, $location, $min, $max, $status, $skills, $description, $requirements] = $row;

            $deadline = match ($status) {
                'expired' => now()->subDays(7),
                'closed' => now()->addDays(5),
                default => now()->addDays(fake()->numberBetween(14, 60)),
            };

            $job = $companies[$companyNo - 1]->jobs()->create([
                'job_category_id' => $categories[$category],
                'title' => $title,
                'description' => $description,
                'requirements' => $requirements,
                'employment_type' => $type,
                'is_remote' => $remote,
                'location' => $location,
                'experience_level' => $level,
                'salary_min' => $min,
                'salary_max' => $max,
                'salary_currency' => 'USD',
                'application_deadline' => $deadline->toDateString(),
            ]);

            $this->applyStatus($job, $status, $admin);

            $job->skills()->sync(Skill::whereIn('name', $skills)->pluck('id'));
        }
    }

    /**
     * Status and review fields are not mass-assignable on purpose, so they are forced here.
     */
    private function applyStatus(JobPosting $job, string $status, User $admin): void
    {
        $reviewedAt = now()->subDays(fake()->numberBetween(5, 25));

        if ($status === JobPosting::STATUS_DRAFT) {
            return;
        }

        if ($status === JobPosting::STATUS_PENDING_APPROVAL) {
            $job->forceFill(['status' => $status])->save();

            return;
        }

        if ($status === JobPosting::STATUS_REJECTED) {
            $job->forceFill([
                'status' => $status,
                'rejection_reason' => 'The job description is too vague. Please add concrete responsibilities and requirements, then resubmit.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => $reviewedAt,
            ])->save();

            return;
        }

        // published, closed and expired jobs were all approved at some point
        $job->forceFill([
            'status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => $reviewedAt,
            'published_at' => $reviewedAt,
        ])->save();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function jobs(): array
    {
        return [
            // Company 1: Mekong Digital Solutions
            [1, 'information-technology', 'Laravel Backend Developer', 'full_time', 'mid', false, 'Phnom Penh', 800, 1400, 'published',
                ['PHP', 'Laravel', 'MySQL', 'REST API', 'Git'],
                'Build and maintain REST APIs for client projects, working closely with frontend developers and designers.',
                '3+ years of PHP and Laravel, solid MySQL knowledge and experience writing automated tests.'],
            [1, 'information-technology', 'React Frontend Developer', 'full_time', 'junior', false, 'Phnom Penh', 600, 1000, 'published',
                ['JavaScript', 'React', 'Tailwind CSS', 'HTML/CSS', 'Git'],
                'Create responsive, accessible interfaces for web applications and collaborate on reusable components.',
                '1+ year with React, good HTML and CSS skills and an eye for detail.'],
            [1, 'information-technology', 'DevOps Engineer', 'full_time', 'senior', false, 'Phnom Penh', 1500, 2500, 'pending_approval',
                ['Docker', 'Linux', 'Git'],
                'Own our deployment pipelines, monitoring and server infrastructure across client environments.',
                '5+ years of Linux administration, containers and CI/CD, with strong troubleshooting skills.'],
            [1, 'information-technology', 'Software Engineering Intern', 'internship', 'entry', false, 'Phnom Penh', 150, 250, 'published',
                ['PHP', 'JavaScript', 'Git'],
                'Learn how production software is built while contributing to real features under a mentor.',
                'Studying or recently completed a computer science degree, curious and eager to learn.'],
            [1, 'information-technology', 'QA Tester', 'contract', 'junior', true, null, 500, 800, 'closed',
                ['Agile Scrum', 'Communication'],
                'Test web applications, write clear bug reports and verify fixes in each sprint.',
                'Experience with manual testing and a methodical approach to finding defects.'],

            // Company 2: Angkor Fintech
            [2, 'information-technology', 'Data Analyst', 'full_time', 'mid', false, 'Phnom Penh', 900, 1500, 'published',
                ['SQL', 'Data Analysis', 'Python', 'Excel'],
                'Analyse payment and lending data, build dashboards and present insights to business teams.',
                '2+ years in analytics, strong SQL and the ability to explain findings simply.'],
            [2, 'finance-and-accounting', 'Senior Accountant', 'full_time', 'senior', false, 'Phnom Penh', 1000, 1600, 'published',
                ['Accounting', 'Excel', 'Financial Analysis'],
                'Lead month-end close, prepare financial statements and support audits and tax filings.',
                '5+ years of accounting experience and a relevant qualification.'],
            [2, 'customer-service', 'Customer Support Officer', 'full_time', 'entry', false, 'Phnom Penh', 350, 500, 'published',
                ['Customer Service', 'Communication', 'English'],
                'Answer customer questions by phone and chat and resolve payment issues with the operations team.',
                'Clear communication in Khmer and English, patience and a service mindset.'],
            [2, 'information-technology', 'Product Manager', 'full_time', 'lead', false, 'Phnom Penh', 2000, 3200, 'rejected',
                ['Project Management', 'Agile Scrum', 'Communication'],
                'Lead product strategy.',
                'Product experience.'],
            [2, 'finance-and-accounting', 'Financial Analyst Intern', 'internship', 'entry', false, 'Phnom Penh', 200, 300, 'published',
                ['Excel', 'Financial Analysis'],
                'Support the finance team with reports, forecasts and data checks while learning the fintech business.',
                'Studying finance, accounting or economics and comfortable with spreadsheets.'],

            // Company 3: Bayon Logistics
            [3, 'logistics-and-supply-chain', 'Logistics Coordinator', 'full_time', 'junior', false, 'Sihanoukville', 450, 700, 'published',
                ['Logistics Planning', 'Supply Chain', 'Excel'],
                'Plan shipments, track containers and keep customers informed about delivery schedules.',
                '1+ year in logistics or shipping and good organisational skills.'],
            [3, 'logistics-and-supply-chain', 'Warehouse Supervisor', 'full_time', 'mid', false, 'Sihanoukville', 600, 900, 'published',
                ['Supply Chain', 'Logistics Planning', 'Communication'],
                'Manage a warehouse team, inventory accuracy and safe loading and unloading operations.',
                '3+ years in warehouse operations including team leadership.'],
            [3, 'marketing-and-sales', 'Sales Executive (Freight)', 'full_time', 'mid', false, 'Phnom Penh', 500, 1000, 'published',
                ['Sales', 'Negotiation', 'Communication'],
                'Win new freight customers, prepare quotations and grow relationships with existing accounts.',
                '2+ years in B2B sales, strong negotiation skills and a willingness to travel.'],
            [3, 'human-resources', 'HR Officer', 'full_time', 'mid', false, 'Phnom Penh', 600, 900, 'expired',
                ['Recruitment', 'Communication', 'Excel'],
                'Handle recruitment, onboarding and employee records for our growing operations teams.',
                '2+ years of HR experience and knowledge of Cambodian labour requirements.'],

            // Company 4: Tonle Sap Hospitality Group
            [4, 'hospitality-and-tourism', 'Front Office Supervisor', 'full_time', 'mid', false, 'Siem Reap', 500, 800, 'published',
                ['Hospitality Management', 'Customer Service', 'English'],
                'Supervise the front desk team, handle guest requests and keep check-in and check-out running smoothly.',
                '3+ years in hotel front office, strong English and leadership skills.'],
            [4, 'marketing-and-sales', 'Digital Marketing Specialist', 'full_time', 'mid', false, 'Siem Reap', 600, 1000, 'published',
                ['Digital Marketing', 'SEO', 'Social Media', 'Content Writing'],
                'Plan campaigns for our hotels and restaurants, manage social channels and report on bookings.',
                '2+ years in digital marketing for tourism or hospitality.'],
            [4, 'education-and-training', 'English Trainer (Staff Training)', 'part_time', 'junior', false, 'Siem Reap', 300, 500, 'published',
                ['Teaching', 'English', 'Communication'],
                'Teach practical English to hotel staff in evening classes and track their progress.',
                'Fluent English, teaching experience or certification is a plus.'],
            [4, 'hospitality-and-tourism', 'Guest Relations Officer', 'full_time', 'entry', false, 'Siem Reap', 350, 500, 'pending_approval',
                ['Customer Service', 'English', 'Communication'],
                'Welcome guests, arrange local tours and make sure every stay feels personal.',
                'Warm personality, good English and interest in hospitality.'],

            // Company 5: Kampot Creative Studio (pending verification, so drafts only)
            [5, 'design-and-creative', 'UI/UX Designer', 'full_time', 'mid', true, null, 700, 1200, 'draft',
                ['Figma', 'UI/UX Design', 'Communication'],
                'Design websites and apps for our clients, from research and wireframes to polished prototypes.',
                '3+ years of UI/UX design with a portfolio of shipped work.'],
            [5, 'design-and-creative', 'Content Writer', 'part_time', 'junior', true, null, 250, 450, 'draft',
                ['Content Writing', 'SEO', 'English'],
                'Write clear, engaging copy for websites, social posts and brand stories.',
                'Strong English writing and a portfolio of published samples.'],
        ];
    }
}