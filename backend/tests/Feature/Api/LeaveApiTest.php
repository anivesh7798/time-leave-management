<?php

namespace Tests\Feature\Api;

use App\Models\Leave;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_creates_leave(): void
    {
        $response = $this->postJson('/api/leaves', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-03',
        ]);

        $response->assertCreated();

        $leave = Leave::where('user_id', $this->user->id)->firstOrFail();
        $this->assertSame('2026-06-01', $leave->start_date->toDateString());
        $this->assertSame('2026-06-03', $leave->end_date->toDateString());
    }

    public function test_rejects_when_end_before_start(): void
    {
        $response = $this->postJson('/api/leaves', [
            'start_date' => '2026-06-05',
            'end_date' => '2026-06-01',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('end_date');
    }

    public function test_rejects_overlapping_leave(): void
    {
        Leave::factory()->create([
            'user_id' => $this->user->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-15',
        ]);

        $response = $this->postJson('/api/leaves', [
            'start_date' => '2026-06-14',
            'end_date' => '2026-06-20',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Leave overlaps with an existing leave.');
    }

    public function test_rejects_leave_when_logs_exist_in_range(): void
    {
        TimeLog::factory()->create([
            'user_id' => $this->user->id,
            'project_id' => Project::factory()->create()->id,
            'work_date' => '2026-06-12',
        ]);

        $response = $this->postJson('/api/leaves', [
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-15',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Time logs exist within this leave range.');
    }

    public function test_lists_user_leaves(): void
    {
        Leave::factory()->count(3)->create(['user_id' => $this->user->id]);
        Leave::factory()->create(['user_id' => User::factory()]);

        $response = $this->getJson('/api/leaves');

        $response->assertOk()->assertJsonCount(3, 'data');
    }
}
