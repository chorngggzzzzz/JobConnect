<?php

namespace Database\Seeders;

use App\Models\JobCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Information Technology',
            'Design and Creative',
            'Marketing and Sales',
            'Finance and Accounting',
            'Human Resources',
            'Customer Service',
            'Logistics and Supply Chain',
            'Hospitality and Tourism',
            'Education and Training',
            'Healthcare',
        ];

        foreach ($categories as $name) {
            JobCategory::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
            ]);
        }
    }
}