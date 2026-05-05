<?php

namespace App\Repositories\Eloquent;

use App\Models\TimeLog;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use Illuminate\Support\Collection;

class TimeLogRepository implements TimeLogRepositoryInterface
{
    public function getByUserAndDate(int $userId, string $date): Collection
    {
        return TimeLog::with('project:id,name')
            ->forUserOnDate($userId, $date)
            ->orderBy('id')
            ->get();
    }

    public function totalMinutesForDate(int $userId, string $date): int
    {
        return (int) TimeLog::forUserOnDate($userId, $date)->sum('minutes_spent');
    }

    public function existsInRange(int $userId, string $start, string $end): bool
    {
        return TimeLog::where('user_id', $userId)
            ->whereBetween('work_date', [$start, $end])
            ->exists();
    }

    public function bulkInsert(array $rows): void
    {
        TimeLog::insert($rows);
    }
}
