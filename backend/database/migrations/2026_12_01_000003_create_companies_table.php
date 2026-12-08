<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name', 150)->index();
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->string('industry', 100)->nullable();
            $table->enum('company_size', ['1-10', '11-50', '51-200', '201-500', '501+'])->nullable();
            $table->string('website')->nullable();
            $table->string('location', 150)->nullable();
            $table->string('logo_path')->nullable();
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])
                ->default('pending')
                ->index();
            $table->string('verification_rejection_reason', 500)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};