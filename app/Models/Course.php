<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'published', 'archived'];

    public const TRACKS = ['development', 'marketing', 'sales', 'general'];

    protected $fillable = [
        'title', 'slug', 'track', 'level', 'summary', 'description', 'outcomes',
        'skills', 'cover_path', 'instructor_name', 'duration_weeks', 'price',
        'status', 'created_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Course $course) {
            if (empty($course->slug)) {
                $base = Str::slug($course->title) ?: 'course';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.++$i;
                }
                $course->slug = $slug;
            }
        });
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function cohorts()
    {
        return $this->hasMany(CourseCohort::class)->orderBy('starts_at');
    }

    public function sessions()
    {
        return $this->hasMany(CourseSession::class)->orderBy('session_at');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function skillsList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->skills))));
    }
}
