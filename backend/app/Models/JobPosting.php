<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPosting extends Model
{
    use SoftDeletes;

    /**
     * The table is named "jobs" (approved ERD); the class is JobPosting so it
     * is never confused with Laravel's queue Job classes.
     */
    protected $table = 'jobs';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    /**
     * company_id, status, rejection_reason, reviewed_* and published_at
     * are set by application code only.
     */
    protected $fillable = [
        'job_category_id',
        'title',
        'description',
        'requirements',
        'employment_type',
        'is_remote',
        'location',
        'experience_level',
        'salary_min',
        'salary_max',
        'salary_currency',
        'application_deadline',
    ];

    protected function casts(): array
    {
        return [
            'is_remote' => 'boolean',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'application_deadline' => 'date',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    // ---- Relationships ----

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'job_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_skills', 'job_id', 'skill_id')
            ->withTimestamps();
    }

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs', 'job_id', 'user_id')
            ->withTimestamps();
    }

    // ---- Scopes and helpers ----

    /**
     * Jobs visible in public search: published and not past the deadline.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereDate('application_deadline', '>=', today());
    }

    /**
     * Business rule BR-007: only published jobs before the deadline accept applications.
     */
    public function isOpenForApplications(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->application_deadline->greaterThanOrEqualTo(today());
    }
}