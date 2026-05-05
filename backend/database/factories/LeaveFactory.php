<?php

namespace Database\Factories;

use App\Models\Leave;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeaveFactory extends Factory
{
    protected $model = Leave::class;

    public function definition(): array
    {
        $start = now()->subDays(rand(1, 5))->toDateString();
        $end = now()->subDays(rand(0, 0))->toDateString();

        return [
            'user_id' => User::factory(),
            'start_date' => $start,
            'end_date' => $end >= $start ? $end : $start,
        ];
    }
}
