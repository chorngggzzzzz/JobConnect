<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_category_id')->constrained('job_categories')->restrictOnDelete();
            $table->string('title', 150)->index();
            $table->text('description');
            $table->text('requirements');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'internship']);
            $table->boolean('is_remote')->default(false);
            $table->string('location', 150)->nullable();
            $table->enum('experience_level', ['entry', 'junior', 'mid', 'senior', 'lead']);
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->char('salary_currency', 3)->nullable()->default('USD');
            $table->enum('status', [
                'draft',
                'pending_approval',
                'published',
                'closed',
                'rejected',
                'expired',
            ])->default('draft');
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->date('application_deadline');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'application_deadline']);
        });

        DB::statement(
            'ALTER TABLE jobs ADD CONSTRAINT jobs_salary_range_check CHECK ('
            .'(salary_min IS NULL OR salary_min >= 0) '
            .'AND (salary_max IS NULL OR salary_min IS NULL OR salary_max >= salary_min))'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};