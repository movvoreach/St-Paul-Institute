<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A term inside an academic year (Semester 1, Semester 2, summer term…). */
class Semester extends Model
{
    protected $primaryKey = 'semester_id';

    protected $fillable = ['academic_year_id', 'semester_name', 'start_date', 'end_date', 'is_active'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'academic_year_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'semester_id', 'semester_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'semester_id', 'semester_id');
    }

    /** "2025-2026 · Semester 1" */
    public function getLabelAttribute(): string
    {
        return trim(($this->academicYear?->year_name ? $this->academicYear->year_name.' · ' : '').$this->semester_name);
    }

    /** upcoming | current | finished, from today's date. */
    public function getPhaseAttribute(): string
    {
        $today = now()->startOfDay();
        if ($this->start_date && $today->lt($this->start_date)) {
            return 'upcoming';
        }

        return $this->end_date && $today->gt($this->end_date) ? 'finished' : 'current';
    }
}
