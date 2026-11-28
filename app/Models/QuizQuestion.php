<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $fillable = ['quiz_id', 'question', 'options', 'correct_index', 'explanation', 'points', 'position'];

    protected $casts = ['options' => 'array', 'correct_index' => 'integer', 'points' => 'integer'];
}
