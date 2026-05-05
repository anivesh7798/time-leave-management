<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Leave;
use App\Repositories\Contracts\LeaveRepositoryInterface;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    public function __construct(
        private readonly LeaveRepositoryInterface $leaves,
        private readonly TimeLogRepositoryInterface $timeLogs,
    ) {}

    public function listForUser(int $userId): Collection
    {
        return $this->leaves->listForUser($userId);
    }

    public function apply(int $userId, string $start, string $end): Leave
    {
        if ($start > $end) {
            throw new DomainException('Start date must be before end date.');
        }

        return DB::transaction(function () use ($userId, $start, $end) {
            if ($this->leaves->hasOverlap($userId, $start, $end)) {
                throw new DomainException('Leave overlaps with an existing leave.');
            }

            if ($this->timeLogs->existsInRange($userId, $start, $end)) {
                throw new DomainException('Time logs exist within this leave range.');
            }

            return $this->leaves->create([
                'user_id' => $userId,
                'start_date' => $start,
                'end_date' => $end,
            ]);
        });
    }
}
