<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    protected $table = 'enrollments';
    protected $primaryKey = 'enrollment_id';

    protected $fillable = [
        'student_id',
        'course_id',
        'class_room_id',
        'academic_year_id',
        'semester_id',
        'enrollment_date',
        'status',
        'note',
        'final_score',
        'final_letter',
        'grade_points',
        'credits',
        'result_finalized_at',
        'result_finalized_by',
    ];

    protected $casts = [
        'final_score' => 'integer',
        'grade_points' => 'float',
        'credits' => 'float',
        'result_finalized_at' => 'datetime',
    ];

    /** The official result has been saved and no longer follows later score changes. */
    public function isFinalized(): bool
    {
        return $this->result_finalized_at !== null;
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function finalizedBy()
    {
        return $this->belongsTo(User::class, 'result_finalized_by');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id', 'academic_year_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }
}
