<?php

namespace App\Repositories\Eloquent;

use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use Illuminate\Support\Collection;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function listActive(): Collection
    {
        return Project::active()->orderBy('name')->get(['id', 'name']);
    }
}
