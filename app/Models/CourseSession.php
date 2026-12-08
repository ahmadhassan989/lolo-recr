<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id', 'title', 'session_at', 'duration_minutes',
        'location', 'meeting_url', 'instructor', 'notes',
    ];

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
