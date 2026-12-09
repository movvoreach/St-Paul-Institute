<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    /** Academic calendar types: label (Khmer / English), colour, and the category the mobile app shows. */
    public const TYPES = [
        'semester' => ['label' => 'កាលវិភាគឆមាស', 'en' => 'Semester schedule', 'color' => '#0568a0', 'icon' => 'fa-columns', 'category' => 'Campus'],
        'exam' => ['label' => 'ការប្រឡង', 'en' => 'Examination', 'color' => '#dc2626', 'icon' => 'fa-file-signature', 'category' => 'Exam'],
        'holiday' => ['label' => 'ថ្ងៃឈប់សម្រាក', 'en' => 'Holiday', 'color' => '#16a34a', 'icon' => 'fa-umbrella-beach', 'category' => 'Campus'],
        'academic' => ['label' => 'សេចក្ដីជូនដំណឹងសិក្សា', 'en' => 'Academic notice', 'color' => '#7c3aed', 'icon' => 'fa-bullhorn', 'category' => 'Deadline'],
        'event' => ['label' => 'ព្រឹត្តិការណ៍', 'en' => 'University event', 'color' => '#0891b2', 'icon' => 'fa-star', 'category' => 'Campus'],
    ];

    /** Shown on the calendar but not stored as events (read live from homework / quizzes / semesters). */
    public const DERIVED_TYPES = [
        'deadline' => ['label' => 'ថ្ងៃផុតកំណត់កិច្ចការ', 'en' => 'Assignment deadline', 'color' => '#ea580c', 'icon' => 'fa-hourglass-end'],
        'term' => ['label' => 'រយៈពេលឆមាស', 'en' => 'Semester period', 'color' => '#93c5fd', 'icon' => 'fa-columns'],
    ];

    public const EVENT_CATEGORIES = ['Workshop', 'Campus', 'Sports', 'Culture', 'Exam', 'Deadline'];

    public const AUDIENCES = ['all' => 'គ្រប់គ្នា (Everyone)', 'students' => 'និស្សិត (Students)', 'staff' => 'បុគ្គលិក (Staff)'];

    protected $fillable = [
        'event_code', 'title', 'title_kh', 'category', 'starts_at', 'ends_at', 'location', 'speaker',
        'description', 'agenda', 'cover_url', 'cover_path', 'capacity', 'base_attendees', 'is_featured', 'created_by',
        'event_type', 'all_day', 'audience', 'academic_year_id', 'semester_id', 'course_id',
    ];

    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'academic_year_id');
    }

    public function semester(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function course(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeInfo(): array
    {
        return self::TYPES[$this->event_type] ?? self::TYPES['event'];
    }

    public static function nextCode(): string
    {
        $n = (int) static::max('id') + 1;
        do {
            $code = 'EVT-'.str_pad((string) $n++, 3, '0', STR_PAD_LEFT);
        } while (static::where('event_code', $code)->exists());

        return $code;
    }

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'agenda' => 'array',
        'is_featured' => 'boolean',
        'all_day' => 'boolean',
    ];

    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_rsvps')->withTimestamps();
    }

    public function media(): HasMany
    {
        return $this->hasMany(MediaAsset::class)->latest();
    }

    /** Uploaded cover served through the API (works for emulator hosts); else external URL. */
    public function coverImageUrl(): ?string
    {
        return $this->cover_path ? url("/api/events/{$this->id}/cover") : $this->cover_url;
    }

    protected static function booted(): void
    {
        static::deleted(function (Event $e) {
            if ($e->cover_path) {
                Storage::disk('public')->delete($e->cover_path);
            }
        });
    }
}
