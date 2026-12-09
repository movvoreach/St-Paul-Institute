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
    ];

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
