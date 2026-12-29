<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $fillable = ['quiz_id', 'question', 'options', 'correct_index', 'explanation', 'points', 'position', 'kind', 'answer_text'];

    protected $hidden = ['answer_text', 'correct_index', 'explanation'];

    protected $casts = ['options' => 'array', 'correct_index' => 'integer', 'points' => 'integer'];
}
