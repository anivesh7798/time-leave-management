<?php

namespace App\Repositories\Contracts;

use App\Models\Leave;
use Illuminate\Support\Collection;

interface LeaveRepositoryInterface
{
    public function listForUser(int $userId): Collection;

    public function hasOverlap(int $userId, string $start, string $end): bool;

    public function existsOnDate(int $userId, string $date): bool;

    public function create(array $attributes): Leave;
}
