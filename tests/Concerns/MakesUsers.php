<?php

namespace Tests\Concerns;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

trait MakesUsers
{
    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function userWithRole(string $role): User
    {
        return tap(User::factory()->create())->assignRole($role);
    }

    protected function assignToProject(User $user, Project $project, string $role = 'recruiter'): void
    {
        $user->projectsAssigned()->attach($project->id, ['role' => $role]);
    }
}
