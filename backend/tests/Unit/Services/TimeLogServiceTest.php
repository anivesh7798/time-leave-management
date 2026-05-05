<?php

namespace Tests\Unit\Services;

use App\Exceptions\DomainException;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\User;
use App\Services\TimeLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): TimeLogService
    {
        return app(TimeLogService::class);
    }

    public function test_converts_hhmm_to_minutes_and_persists(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->service()->logTasks($user->id, today()->toDateString(), [
            ['project_id' => $project->id, 'task_description' => 'work', 'time' => '07:45'],
        ]);

        $this->assertDatabaseHas('time_logs', [
            'user_id' => $user->id,
            'minutes_spent' => 7 * 60 + 45,
        ]);
    }

    public function test_rejects_malformed_time(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Time must be in HH:MM format.');

        $this->service()->logTasks($user->id, today()->toDateString(), [
            ['project_id' => $project->id, 'task_description' => 'x', 'time' => '7:5'],
        ]);
    }

    public function test_rejects_zero_time(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Task time must be greater than zero.');

        $this->service()->logTasks($user->id, today()->toDateString(), [
            ['project_id' => $project->id, 'task_description' => 'x', 'time' => '00:00'],
        ]);
    }

    public function test_aggregates_existing_minutes_when_evaluating_limit(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        TimeLog::factory()->create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'work_date' => today(),
            'minutes_spent' => 480,
        ]);

        $this->service()->logTasks($user->id, today()->toDateString(), [
            ['project_id' => $project->id, 'task_description' => 'A', 'time' => '01:00'],
            ['project_id' => $project->id, 'task_description' => 'B', 'time' => '01:00'],
        ]);

        $this->assertDatabaseCount('time_logs', 3);
    }
}
