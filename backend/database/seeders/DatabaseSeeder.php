<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Refusing to seed demo data in production.');

            return;
        }

        if (User::query()->exists()) {
            $this->command->warn('The database already contains users. Run "php artisan migrate:fresh --seed" for a clean reset.');

            return;
        }

        DB::transaction(function () {
            $this->call([
                JobCategorySeeder::class,
                SkillSeeder::class,
                UserSeeder::class,
                CompanySeeder::class,
                JobPostingSeeder::class,
                ResumeSeeder::class,
                ApplicationSeeder::class,
                SavedJobSeeder::class,
            ]);
        });
    }
}