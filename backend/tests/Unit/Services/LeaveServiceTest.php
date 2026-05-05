<?php

namespace Tests\Unit\Services;

use App\Exceptions\DomainException;
use App\Models\Leave;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): LeaveService
    {
        return app(LeaveService::class);
    }

    public function test_creates_leave_when_no_conflicts(): void
    {
        $user = User::factory()->create();

        $leave = $this->service()->apply($user->id, '2026-09-01', '2026-09-03');

        $this->assertSame($user->id, $leave->user_id);
        $this->assertDatabaseCount('leaves', 1);
    }

    public function test_throws_on_overlap(): void
    {
        $user = User::factory()->create();
        Leave::factory()->create([
            'user_id' => $user->id,
            'start_date' => '2026-09-05',
            'end_date' => '2026-09-10',
        ]);

        $this->expectException(DomainException::class);
        $this->service()->apply($user->id, '2026-09-08', '2026-09-12');
    }

    public function test_throws_when_start_after_end(): void
    {
        $user = User::factory()->create();

        $this->expectException(DomainException::class);
        $this->service()->apply($user->id, '2026-09-10', '2026-09-05');
    }
}
