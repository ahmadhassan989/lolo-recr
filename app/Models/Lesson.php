<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use Concerns\HasLocalizedFields, HasFactory;

    public const TYPES = ['video', 'text', 'file'];

    protected $fillable = [
        'course_id', 'title_ar', 'title_en', 'type', 'content_ar', 'content_en',
        'video_url', 'attachment_path', 'duration_minutes', 'position', 'is_preview',
    ];

    public function getTitleAttribute(): ?string
    {
        return $this->loc('title');
    }

    public function getContentAttribute(): ?string
    {
        return $this->loc('content');
    }

    protected $casts = [
        'is_preview' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }

    public function embedUrl(): ?string
    {
        if (! $this->video_url) {
            return null;
        }
        $url = $this->video_url;
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]+)#', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }
        if (preg_match('#vimeo\.com/(\d+)#', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return $url;
    }
}
