<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    use Concerns\HasLocalizedFields;

    protected $fillable = ['quiz_id', 'question_ar', 'question_en', 'options_ar', 'options_en', 'correct_option', 'position'];

    protected $casts = ['options_ar' => 'array', 'options_en' => 'array'];

    public function getQuestionAttribute(): ?string
    {
        return $this->loc('question');
    }

    public function getOptionsAttribute(): array
    {
        return $this->loc('options') ?? [];
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}
