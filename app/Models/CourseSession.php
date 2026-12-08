<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseSession extends Model
{
    use Concerns\HasLocalizedFields;
    use HasFactory;

    protected $fillable = [
        'course_id', 'title_ar', 'title_en', 'session_at', 'duration_minutes',
        'location_ar', 'location_en', 'meeting_url', 'instructor', 'notes',
    ];

    public function getTitleAttribute(): ?string
    {
        return $this->loc('title');
    }

    public function getLocationAttribute(): ?string
    {
        return $this->loc('location');
    }

    protected $casts = ['session_at' => 'datetime'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function attendance()
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function isPast(): bool
    {
        return $this->session_at->isPast();
    }
}
