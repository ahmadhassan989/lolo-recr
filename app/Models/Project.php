<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use Concerns\HasLocalizedFields, HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'title_ar',
        'title_en',
        'department',
        'location_ar',
        'location_en',
        'description_ar',
        'description_en',
        'status',
        'created_by',
        'team_lead_id',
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

    /**
     * @return HasMany<Application>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<Job>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * @return BelongsTo<User, Project>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ProjectUser>
     */
    public function team(): HasMany
    {
        return $this->hasMany(ProjectUser::class);
    }

    /**
     * @return BelongsTo<User, Project>
     */
    public function teamLead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_lead_id');
    }
}
