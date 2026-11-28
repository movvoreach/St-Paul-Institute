<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkSubmission extends Model
{
    protected $fillable = [
        'homework_id', 'user_id', 'answer_text', 'file_path', 'file_name',
        'status', 'grade', 'feedback', 'submitted_at', 'graded_at',
    ];

    protected $casts = ['submitted_at' => 'datetime', 'graded_at' => 'datetime', 'grade' => 'integer'];

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
