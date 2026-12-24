<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            'PHP', 'Laravel', 'MySQL', 'Git', 'REST API', 'JavaScript', 'React',
            'Tailwind CSS', 'HTML/CSS', 'Node.js', 'Python', 'SQL', 'Data Analysis',
            'Docker', 'Linux', 'Figma', 'UI/UX Design', 'Project Management',
            'Agile Scrum', 'Communication', 'English', 'Teaching', 'Accounting',
            'Excel', 'Financial Analysis', 'Digital Marketing', 'SEO',
            'Content Writing', 'Social Media', 'Sales', 'Negotiation',
            'Customer Service', 'Hospitality Management', 'Logistics Planning',
            'Supply Chain', 'Recruitment',
        ];

        foreach ($skills as $name) {
            Skill::create(['name' => $name]);
        }
    }
}