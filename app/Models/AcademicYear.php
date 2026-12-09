<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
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
}
