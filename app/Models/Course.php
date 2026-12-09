<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Course extends Model
{
    use Concerns\HasLocalizedFields, HasFactory;

    public const STATUSES = ['draft', 'published', 'archived'];

    public const TRACKS = ['development', 'marketing', 'sales', 'general'];

    protected $fillable = [
        'title_ar', 'title_en', 'slug', 'track', 'level', 'summary_ar', 'summary_en',
        'description_ar', 'description_en', 'outcomes_ar', 'outcomes_en',
        'skills', 'cover_path', 'instructor_name', 'instructor_id', 'duration_weeks', 'price',
        'status', 'submitted_at', 'created_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'submitted_at' => 'datetime',
    ];

    public function getTitleAttribute(): ?string
    {
        return $this->loc('title');
    }

    public function getSummaryAttribute(): ?string
    {
        return $this->loc('summary');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->loc('description');
    }

    public function getOutcomesAttribute(): ?string
    {
        return $this->loc('outcomes');
    }

    protected static function booted(): void
    {
        static::creating(function (Course $course) {
            if (empty($course->slug)) {
                $base = Str::slug($course->title_en ?: $course->title_ar) ?: 'course';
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

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** Draft that an instructor saved — waiting on admin to publish. */
    public function needsReview(): bool
    {
        return $this->status === 'draft' && $this->submitted_at !== null;
    }

    public function skillsList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->skills))));
    }
}
