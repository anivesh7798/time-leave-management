<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TimeLogFactory extends Factory
{
    protected $model = TimeLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'project_id' => Project::factory(),
            'work_date' => now()->toDateString(),
            'minutes_spent' => 60,
            'task_description' => $this->faker->sentence(),
        ];
    }
}
