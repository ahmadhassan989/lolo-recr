<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    use Concerns\HasLocalizedFields, HasFactory;

    protected $fillable = ['course_id', 'lesson_id', 'title_ar', 'title_en', 'pass_score'];

    public function getTitleAttribute(): ?string
    {
        return $this->loc('title');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
