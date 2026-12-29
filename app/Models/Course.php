<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    /** Approval workflow (archived is tracked separately by archived_at). */
    public const APPROVAL_STATUSES = [
        'draft' => ['label' => 'ព្រាង', 'en' => 'Draft', 'class' => 'secondary', 'icon' => 'fa-pencil-alt'],
        'pending' => ['label' => 'រង់ចាំអនុម័ត', 'en' => 'Pending review', 'class' => 'warning', 'icon' => 'fa-hourglass-half'],
        'approved' => ['label' => 'បានអនុម័ត', 'en' => 'Approved', 'class' => 'success', 'icon' => 'fa-check-circle'],
        'rejected' => ['label' => 'ត្រូវបានបដិសេធ', 'en' => 'Rejected', 'class' => 'danger', 'icon' => 'fa-times-circle'],
    ];

    protected $primaryKey = 'course_id';

    protected $fillable = [
        'course_category_id',
        'department_id',
        'course_code',
        'course_name',
        'description',
        'visibility',
        'thumbnail_url',
        'level',
        'course_type',
        'requirements',
        'outcomes',
        'price',
        'is_sequential',
        'in_app_purchase',
        'access_days',
        'drip_content',
        'meta_keywords',
        'meta_description',
        'approval_status',
        'submitted_at',
        'submitted_by',
        'reviewed_at',
        'reviewed_by',
        'review_note',
        'credits',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_sequential' => 'boolean',
        'in_app_purchase' => 'boolean',
        'drip_content' => 'boolean',
        'access_days' => 'integer',
        'archived_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'credits' => 'float',
    ];

    /** Credits counted for GPA: the course's own value, else the institute default (3). */
    public function effectiveCredits(): ?float
    {
        return \App\Support\GradingPolicy::credits($this->course_code, $this->credits);
    }

    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'approved') === 'approved';
    }

    /** Draft or rejected: the teacher may (re)submit it for review. */
    public function canBeSubmitted(): bool
    {
        return in_array($this->approval_status, ['draft', 'rejected'], true) && ! $this->isArchived();
    }

    public function approvalInfo(): array
    {
        return self::APPROVAL_STATUSES[$this->approval_status ?? 'approved'] ?? self::APPROVAL_STATUSES['approved'];
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Thumbnails we store ourselves are saved as relative paths ("storage/...") so
     * they work from any host (iOS simulator, Android emulator, phone on Wi-Fi).
     * This turns them into a full URL for the current request; external URLs pass through.
     */
    public function getThumbnailUrlAttribute(?string $value): ?string
    {
        return self::absoluteThumbnail($value);
    }

    public static function absoluteThumbnail(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (preg_match('#^https?://#i', $value)) {
            // Older rows stored the full URL of whatever host was used at upload time.
            if (preg_match('#^https?://[^/]+/(storage/courses/.+)$#i', $value, $m)) {
                return url($m[1]);
            }

            return $value;
        }

        return url(ltrim($value, '/'));
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'course_id', 'required_id');
    }

    public function eligible(int $studentId): bool
    {
        $required = $this->prerequisites()->pluck('courses.course_id');
        if ($required->isEmpty()) return true;
        $taken = Enrollment::where('student_id', $studentId)->whereIn('course_id', $required)->get();
        $certificates = app(\App\Services\CertificateService::class);
        return $required->diff($taken->filter(fn ($e) => $certificates->eligibility($e)['eligible'])->pluck('course_id'))->isEmpty();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id', 'course_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'course_teacher', 'course_id', 'teacher_id');
    }

    public function courseModules(): HasMany
    {
        return $this->hasMany(CourseModule::class, 'course_id', 'course_id')->orderBy('module_number');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id', 'course_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(ContentLesson::class, 'course_id', 'course_id');
    }
}
