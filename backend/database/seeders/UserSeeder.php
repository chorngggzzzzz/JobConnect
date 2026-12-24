<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Platform Admin',
            'email' => 'admin@example.com',
            'password' => 'Admin12345',
        ]);

        $employers = ['Vanna Chhay', 'Sophal Meas', 'Narith Seng', 'Davy Oun', 'Rina Khem'];

        foreach ($employers as $index => $name) {
            User::factory()->employer()->create([
                'name' => $name,
                'email' => 'employer'.($index + 1).'@example.com',
            ]);
        }

        $seekers = [
            [
                'name' => 'Sokha Lim',
                'headline' => 'Junior Laravel Developer',
                'location' => 'Phnom Penh',
                'summary' => 'Recent graduate building REST APIs with Laravel and MySQL, eager to join a product team.',
                'skills' => ['PHP', 'Laravel', 'MySQL', 'Git', 'REST API'],
            ],
            [
                'name' => 'Dara Chea',
                'headline' => 'Frontend Developer (React)',
                'location' => 'Phnom Penh',
                'summary' => 'Two years of experience building responsive interfaces with React and Tailwind CSS.',
                'skills' => ['JavaScript', 'React', 'Tailwind CSS', 'HTML/CSS', 'Git'],
            ],
            [
                'name' => 'Sreymom Keo',
                'headline' => 'UI/UX Designer',
                'location' => 'Siem Reap',
                'summary' => 'Designer focused on clean, accessible interfaces and clear user flows.',
                'skills' => ['Figma', 'UI/UX Design', 'Communication'],
            ],
            [
                'name' => 'Vannak Sok',
                'headline' => 'Full-Stack Developer',
                'location' => 'Phnom Penh',
                'summary' => 'Five years delivering web applications from database design to deployment.',
                'skills' => ['PHP', 'JavaScript', 'React', 'MySQL', 'Docker', 'Linux'],
            ],
            [
                'name' => 'Chantha Ros',
                'headline' => 'Accountant',
                'location' => 'Battambang',
                'summary' => 'Detail-oriented accountant experienced in bookkeeping, reporting and month-end close.',
                'skills' => ['Accounting', 'Excel', 'Financial Analysis'],
            ],
            [
                'name' => 'Pisey Heng',
                'headline' => 'Digital Marketing Specialist',
                'location' => 'Phnom Penh',
                'summary' => 'Runs search and social campaigns and writes content that converts.',
                'skills' => ['Digital Marketing', 'SEO', 'Content Writing', 'Social Media'],
            ],
            [
                'name' => 'Rithy Phan',
                'headline' => 'Logistics Coordinator',
                'location' => 'Sihanoukville',
                'summary' => 'Coordinates shipments and warehouse schedules for import and export operations.',
                'skills' => ['Logistics Planning', 'Supply Chain', 'Excel'],
            ],
            [
                'name' => 'Kunthea Mao',
                'headline' => 'Customer Support Agent',
                'location' => 'Phnom Penh',
                'summary' => 'Friendly support professional who resolves issues quickly in English and Khmer.',
                'skills' => ['Customer Service', 'Communication', 'English'],
            ],
            [
                'name' => 'Bopha Tith',
                'headline' => 'HR Assistant',
                'location' => 'Kampot',
                'summary' => 'Supports recruitment, onboarding and employee records for growing teams.',
                'skills' => ['Recruitment', 'Communication', 'Excel'],
            ],
            [
                'name' => 'Samnang Yim',
                'headline' => 'Data Analyst',
                'location' => 'Phnom Penh',
                'summary' => 'Turns messy data into clear dashboards using SQL, Python and Excel.',
                'skills' => ['SQL', 'Data Analysis', 'Python', 'Excel'],
            ],
        ];

        foreach ($seekers as $index => $data) {
            $number = $index + 1;

            $user = User::factory()->jobSeeker()->create([
                'name' => $data['name'],
                'email' => 'seeker'.$number.'@example.com',
            ]);

            $user->jobSeekerProfile()->create([
                'headline' => $data['headline'],
                'phone' => '+855 99 000 '.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'location' => $data['location'],
                'summary' => $data['summary'],
            ]);

            $user->skills()->sync(Skill::whereIn('name', $data['skills'])->pluck('id'));
        }
    }
}