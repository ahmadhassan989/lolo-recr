<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use Concerns\HasLocalizedFields, HasFactory;

    /**
     * @var string
     */

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'title_ar',
        'title_en',
        'department',
        'project_id',
        'location_ar',
        'location_en',
        'description_ar',
        'description_en',
        'requirements_ar',
        'requirements_en',
        'skills',
        'employment_type',
        'salary_range',
        'deadline',
        'status',
        'created_by',
    ];

    public function getTitleAttribute(): ?string
    {
        return $this->loc('title');
    }

    public function getLocationAttribute(): ?string
    {
        return $this->loc('location');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->loc('description');
    }

    public function getRequirementsAttribute(): ?string
    {
        return $this->loc('requirements');
    }

    protected $table = 'tbljobs';

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'deadline' => 'date',
    ];

    /**
     * @return BelongsTo<Project, Job>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, Job>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Application>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
