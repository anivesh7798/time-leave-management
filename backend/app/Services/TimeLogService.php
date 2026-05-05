<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Repositories\Contracts\LeaveRepositoryInterface;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TimeLogService
{
    public const MAX_DAILY_MINUTES = 600;
    public const MAX_TASK_MINUTES = 600;

    public function __construct(
        private readonly TimeLogRepositoryInterface $timeLogs,
        private readonly LeaveRepositoryInterface $leaves,
    ) {}

    public function listForDate(int $userId, string $date): Collection
    {
        return $this->timeLogs->getByUserAndDate($userId, $date);
    }

    public function logTasks(int $userId, string $date, array $tasks): void
    {
        if ($this->leaves->existsOnDate($userId, $date)) {
            throw new DomainException('Cannot log time on a leave date.');
        }

        $rows = [];
        $batchTotal = 0;
        $now = now();

        foreach ($tasks as $task) {
            $minutes = $this->hhmmToMinutes($task['time']);

            if ($minutes <= 0) {
                throw new DomainException('Task time must be greater than zero.');
            }

            if ($minutes > self::MAX_TASK_MINUTES) {
                throw new DomainException('A single task cannot exceed 10 hours.');
            }

            $batchTotal += $minutes;

            $rows[] = [
                'user_id' => $userId,
                'project_id' => $task['project_id'],
                'work_date' => $date,
                'minutes_spent' => $minutes,
                'task_description' => $task['task_description'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($userId, $date, $rows, $batchTotal) {
            $existing = $this->timeLogs->totalMinutesForDate($userId, $date);

            if ($existing + $batchTotal > self::MAX_DAILY_MINUTES) {
                throw new DomainException('Total time for the day cannot exceed 10 hours.');
            }

            $this->timeLogs->bulkInsert($rows);
        });
    }

    private function hhmmToMinutes(string $value): int
    {
        if (! preg_match('/^\d{1,2}:[0-5]\d$/', $value)) {
            throw new DomainException('Time must be in HH:MM format.');
        }

        [$h, $m] = array_map('intval', explode(':', $value));

        return $h * 60 + $m;
    }
}
