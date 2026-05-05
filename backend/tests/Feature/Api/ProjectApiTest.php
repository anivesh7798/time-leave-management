<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_active_projects(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Project::factory()->create(['name' => 'Alpha']);
        Project::factory()->create(['name' => 'Beta']);
        Project::factory()->inactive()->create(['name' => 'Zulu']);

        $response = $this->getJson('/api/projects');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.1.name', 'Beta');
    }

    public function test_requires_auth(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
    }
}
