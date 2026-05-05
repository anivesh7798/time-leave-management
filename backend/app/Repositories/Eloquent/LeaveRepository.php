<?php

namespace App\Repositories\Eloquent;

use App\Models\Leave;
use App\Repositories\Contracts\LeaveRepositoryInterface;
use Illuminate\Support\Collection;

class LeaveRepository implements LeaveRepositoryInterface
{
    public function listForUser(int $userId): Collection
    {
        return Leave::where('user_id', $userId)
            ->orderByDesc('start_date')
            ->get();
    }

    public function hasOverlap(int $userId, string $start, string $end): bool
    {
        return Leave::overlapping($userId, $start, $end)->exists();
    }

    public function existsOnDate(int $userId, string $date): bool
    {
        return Leave::where('user_id', $userId)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->exists();
    }

    public function create(array $attributes): Leave
    {
        return Leave::create($attributes);
    }
}
