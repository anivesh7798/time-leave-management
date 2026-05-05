<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface TimeLogRepositoryInterface
{
    public function getByUserAndDate(int $userId, string $date): Collection;

    public function totalMinutesForDate(int $userId, string $date): int;

    public function existsInRange(int $userId, string $start, string $end): bool;

    public function bulkInsert(array $rows): void;
}
