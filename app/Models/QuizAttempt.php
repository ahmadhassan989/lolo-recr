<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $fillable = ['enrollment_id', 'quiz_id', 'score', 'passed', 'answers', 'attempted_at'];

    protected $casts = ['passed' => 'boolean', 'answers' => 'array', 'attempted_at' => 'datetime'];

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}
