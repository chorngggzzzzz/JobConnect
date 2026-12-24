<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $companies = [
            [
                'name' => 'Mekong Digital Solutions',
                'industry' => 'Information Technology',
                'company_size' => '51-200',
                'location' => 'Phnom Penh',
                'description' => 'A software studio building web and mobile products for regional clients. We value clean code, steady delivery and learning on the job.',
                'verified' => true,
            ],
            [
                'name' => 'Angkor Fintech',
                'industry' => 'Financial Technology',
                'company_size' => '201-500',
                'location' => 'Phnom Penh',
                'description' => 'A payments and lending platform helping small businesses move money faster. Our teams combine finance, data and engineering.',
                'verified' => true,
            ],
            [
                'name' => 'Bayon Logistics',
                'industry' => 'Logistics and Transport',
                'company_size' => '51-200',
                'location' => 'Sihanoukville',
                'description' => 'A freight and warehousing company connecting the port to businesses across Cambodia with reliable, on-time delivery.',
                'verified' => true,
            ],
            [
                'name' => 'Tonle Sap Hospitality Group',
                'industry' => 'Hospitality and Tourism',
                'company_size' => '201-500',
                'location' => 'Siem Reap',
                'description' => 'A group of boutique hotels and restaurants known for warm service and local experiences for visitors from around the world.',
                'verified' => true,
            ],
            [
                'name' => 'Kampot Creative Studio',
                'industry' => 'Design and Creative',
                'company_size' => '11-50',
                'location' => 'Kampot',
                'description' => 'A small design agency creating brands, websites and campaigns for startups and cultural organisations.',
                'verified' => false,
            ],
        ];

        foreach ($companies as $index => $data) {
            $owner = User::where('email', 'employer'.($index + 1).'@example.com')->firstOrFail();

            $company = $owner->company()->create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'description' => $data['description'],
                'industry' => $data['industry'],
                'company_size' => $data['company_size'],
                'website' => 'https://'.Str::slug($data['name']).'.example.com',
                'location' => $data['location'],
            ]);

            // Verification fields are not mass-assignable on purpose, so they are forced here.
            if ($data['verified']) {
                $company->forceFill([
                    'verification_status' => Company::VERIFICATION_VERIFIED,
                    'verified_at' => now()->subDays(fake()->numberBetween(10, 60)),
                    'verified_by' => $admin->id,
                ])->save();
            }
        }
    }
}