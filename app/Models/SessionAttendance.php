<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAttendance extends Model
{
    protected $table = 'session_attendance';

    protected $fillable = ['course_session_id', 'enrollment_id', 'attended', 'marked_at', 'marked_by'];

    protected $casts = ['attended' => 'boolean', 'marked_at' => 'datetime'];

    public function session()
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}
