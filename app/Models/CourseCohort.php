<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseCohort extends Model
{
    use Concerns\HasLocalizedFields;

    protected $fillable = ['course_id', 'name_ar', 'name_en', 'starts_at', 'ends_at', 'capacity'];

    public function getNameAttribute(): ?string
    {
        return $this->loc('name');
    }

    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'cohort_id');
    }

    public function seatsTaken(): int
    {
        return $this->enrollments()->where('status', '!=', 'dropped')->count();
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->seatsTaken());
    }

    /**
     * Open for enrollment: not ended and has seats (or unlimited).
     */
    public function isOpen(): bool
    {
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return $this->seatsLeft() === null || $this->seatsLeft() > 0;
    }
}
