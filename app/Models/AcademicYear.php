<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AcademicYear extends Model
{
    /** Relations whose records would be deleted or lose their year if the year were deleted. */
    public const USED_BY = ['semesters', 'enrollments', 'events', 'admittedStudents', 'promotions'];

    protected $primaryKey = 'academic_year_id';

    protected $fillable = [
        'year_name',
        'start_date',
        'end_date',
        'is_active',
    ];


    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class, 'academic_year_id', 'academic_year_id')->orderBy('start_date');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'academic_year_id', 'academic_year_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'academic_year_id', 'academic_year_id');
    }

    public function admittedStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'admission_year_id', 'academic_year_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(StudentPromotion::class, 'academic_year_id', 'academic_year_id');
    }

    /** Uses the counts from loadCount(self::USED_BY) when they are loaded. */
    public function isInUse(): bool
    {
        foreach (self::USED_BY as $relation) {
            if ($this->getAttribute(Str::snake($relation).'_count') ?? $this->{$relation}()->exists()) {
                return true;
            }
        }

        return false;
    }
}
