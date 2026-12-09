<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $primaryKey = 'course_id';

    protected $fillable = [
        'course_category_id',
        'department_id',
        'course_code',
        'course_name',
        'description',
        'visibility',
        'thumbnail_url',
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
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_sequential' => 'boolean',
        'in_app_purchase' => 'boolean',
        'drip_content' => 'boolean',
        'access_days' => 'integer',
        'archived_at' => 'datetime',
    ];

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
