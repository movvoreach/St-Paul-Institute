<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One year-level change of a student (history is kept; nothing is overwritten silently). */
class StudentPromotion extends Model
{
    public const UPDATED_AT = null;

    protected $primaryKey = 'student_promotion_id';

    protected $fillable = ['student_id', 'from_level', 'to_level', 'academic_year_id', 'note', 'promoted_by'];

    protected $casts = ['created_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'academic_year_id');
    }

    public function promoter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'promoted_by');
    }
}
