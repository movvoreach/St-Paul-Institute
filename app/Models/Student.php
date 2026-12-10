<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $primaryKey = 'student_id';

    protected $fillable = [
        'student_code',
        'first_name',
        'last_name',
        'first_name_latin',
        'last_name_latin',
        'gender',
        'date_of_birth',
        'phone',
        'email',
        'address',
        'status',
        'department_id',
        'year_level',
        'admission_year_id',
    ];

    public const YEAR_LEVELS = [1 => 'ឆ្នាំទី ១ (Year 1)', 2 => 'ឆ្នាំទី ២ (Year 2)', 3 => 'ឆ្នាំទី ៣ (Year 3)', 4 => 'ឆ្នាំទី ៤ (Year 4)', 5 => 'ឆ្នាំទី ៥ (Year 5)'];

    /** Program / major (a department). */
    public function program()
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    public function admissionYear()
    {
        return $this->belongsTo(AcademicYear::class, 'admission_year_id', 'academic_year_id');
    }

    public function promotions()
    {
        return $this->hasMany(StudentPromotion::class, 'student_id', 'student_id')->latest('created_at');
    }

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id', 'student_id');
    }

    /** Login account (linked by email). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function getKhmerNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getLatinNameAttribute(): string
    {
        return trim("{$this->first_name_latin} {$this->last_name_latin}");
    }

    public function getFullNameAttribute(): string
    {
        $khmer = $this->khmer_name;
        $latin = $this->latin_name;

        if ($khmer && $latin && $khmer !== $latin) {
            return "{$khmer} ({$latin})";
        }

        return $khmer ?: $latin;
    }

    public function scopeSearch($query, ?string $term)
    {
        if (!$term) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
              ->orWhere('last_name', 'like', "%{$term}%")
              ->orWhere('first_name_latin', 'like', "%{$term}%")
              ->orWhere('last_name_latin', 'like', "%{$term}%")
              ->orWhere('student_code', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%");
        });
    }
}
