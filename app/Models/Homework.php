<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Homework extends Model
{
    protected $table = 'homeworks';

    protected $fillable = [
        'course_id', 'created_by', 'title', 'title_kh', 'instructions', 'due_at',
        'allow_late', 'max_points', 'attachment_path', 'attachment_name', 'is_published',
    ];

    protected $casts = ['allow_late' => 'boolean', 'due_at' => 'datetime', 'is_published' => 'boolean', 'max_points' => 'integer'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }
}
