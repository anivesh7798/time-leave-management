<?php

namespace Tests\Feature\Api;

use App\Models\Leave;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TimeLogApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->project = Project::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_creates_multiple_logs_in_one_request(): void
    {
        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'Spec', 'time' => '02:30'],
                ['project_id' => $this->project->id, 'task_description' => 'Code', 'time' => '03:15'],
            ],
        ]);

        $response->assertCreated();
        $this->assertDatabaseCount('time_logs', 2);
        $this->assertDatabaseHas('time_logs', ['minutes_spent' => 150, 'task_description' => 'Spec']);
        $this->assertDatabaseHas('time_logs', ['minutes_spent' => 195, 'task_description' => 'Code']);
    }

    public function test_rejects_future_date(): void
    {
        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->addDay()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'X', 'time' => '01:00'],
            ],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('work_date');
    }

    public function test_rejects_invalid_time_format(): void
    {
        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'X', 'time' => '1.5'],
            ],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('tasks.0.time');
    }

    public function test_rejects_single_task_over_ten_hours(): void
    {
        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'X', 'time' => '10:30'],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A single task cannot exceed 10 hours.');
    }

    public function test_rejects_when_daily_total_would_exceed_limit(): void
    {
        TimeLog::factory()->create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'work_date' => today(),
            'minutes_spent' => 540,
        ]);

        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'X', 'time' => '01:30'],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Total time for the day cannot exceed 10 hours.');

        $this->assertDatabaseCount('time_logs', 1);
    }

    public function test_blocks_logging_on_leave_date(): void
    {
        Leave::factory()->create([
            'user_id' => $this->user->id,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
        ]);

        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'X', 'time' => '01:00'],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Cannot log time on a leave date.');
    }

    public function test_index_returns_logs_for_date(): void
    {
        TimeLog::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'work_date' => today(),
        ]);

        TimeLog::factory()->create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'work_date' => today()->subDay(),
        ]);

        $response = $this->getJson('/api/time-logs?date='.today()->toDateString());

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_rolls_back_on_failure(): void
    {
        TimeLog::factory()->create([
            'user_id' => $this->user->id,
            'project_id' => $this->project->id,
            'work_date' => today(),
            'minutes_spent' => 540,
        ]);

        $response = $this->postJson('/api/time-logs', [
            'work_date' => today()->toDateString(),
            'tasks' => [
                ['project_id' => $this->project->id, 'task_description' => 'A', 'time' => '00:30'],
                ['project_id' => $this->project->id, 'task_description' => 'B', 'time' => '01:00'],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('time_logs', 1);
    }
}
