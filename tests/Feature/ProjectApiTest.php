<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_all_projects(): void
    {
        Project::factory()->count(3)->create();

        $response = $this->getJson('/api/projects');

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_it_shows_a_single_project(): void
    {
        $project = Project::factory()->create([
            'client_name' => 'Acme Corporation',
            'project_name' => 'Corporate Website Redesign',
        ]);

        $response = $this->getJson("/api/projects/{$project->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $project->id)
            ->assertJsonPath('data.client_name', 'Acme Corporation')
            ->assertJsonPath('data.project_name', 'Corporate Website Redesign');
    }

    public function test_it_returns_a_meaningful_404_for_a_missing_project(): void
    {
        $response = $this->getJson('/api/projects/999');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Project not found.');
    }

    public function test_it_creates_a_project_with_valid_data(): void
    {
        $payload = [
            'client_name' => 'GreenLeaf Cafe',
            'project_name' => 'Online Ordering System',
            'description' => 'Develop an online ordering platform for customers.',
            'status' => 'Planning',
            'priority' => 'Medium',
            'start_date' => '2026-06-10',
            'due_date' => '2026-08-01',
        ];

        $response = $this->postJson('/api/projects', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.client_name', 'GreenLeaf Cafe')
            ->assertJsonPath('data.status', 'Planning');

        $this->assertDatabaseHas('projects', [
            'client_name' => 'GreenLeaf Cafe',
            'project_name' => 'Online Ordering System',
        ]);
    }

    public function test_it_requires_client_name_and_project_name(): void
    {
        $response = $this->postJson('/api/projects', [
            'status' => 'Planning',
            'priority' => 'Medium',
            'start_date' => '2026-06-01',
            'due_date' => '2026-06-10',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['client_name', 'project_name']);
    }

    public function test_it_rejects_an_invalid_status_or_priority(): void
    {
        $response = $this->postJson('/api/projects', [
            'client_name' => 'Acme Corporation',
            'project_name' => 'Website Revamp',
            'status' => 'Cancelled',
            'priority' => 'Urgent',
            'start_date' => '2026-06-01',
            'due_date' => '2026-06-10',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'priority']);
    }

    public function test_it_rejects_a_due_date_earlier_than_the_start_date(): void
    {
        $response = $this->postJson('/api/projects', [
            'client_name' => 'Acme Corporation',
            'project_name' => 'Website Revamp',
            'status' => 'Planning',
            'priority' => 'Medium',
            'start_date' => '2026-06-10',
            'due_date' => '2026-06-01',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    public function test_it_allows_a_due_date_equal_to_the_start_date(): void
    {
        $response = $this->postJson('/api/projects', [
            'client_name' => 'Acme Corporation',
            'project_name' => 'One-Day Workshop',
            'status' => 'Planning',
            'priority' => 'Low',
            'start_date' => '2026-06-10',
            'due_date' => '2026-06-10',
        ]);

        $response->assertCreated();
    }

    public function test_it_updates_a_project(): void
    {
        $project = Project::factory()->create(['status' => 'Planning']);

        $response = $this->putJson("/api/projects/{$project->id}", [
            'client_name' => $project->client_name,
            'project_name' => $project->project_name,
            'description' => $project->description,
            'status' => 'Completed',
            'priority' => $project->priority->value,
            'start_date' => $project->start_date->toDateString(),
            'due_date' => $project->due_date->toDateString(),
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'Completed');
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'status' => 'Completed']);
    }

    public function test_it_deletes_a_project(): void
    {
        $project = Project::factory()->create();

        $response = $this->deleteJson("/api/projects/{$project->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_it_filters_projects_by_status(): void
    {
        Project::factory()->create(['status' => 'Completed']);
        Project::factory()->create(['status' => 'Planning']);
        Project::factory()->create(['status' => 'Planning']);

        $response = $this->getJson('/api/projects?status=Planning');

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_it_filters_projects_by_priority(): void
    {
        Project::factory()->create(['priority' => 'High']);
        Project::factory()->create(['priority' => 'Low']);

        $response = $this->getJson('/api/projects?priority=High');

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_it_searches_projects_by_client_or_project_name(): void
    {
        Project::factory()->create(['client_name' => 'Bright Realty', 'project_name' => 'Property Listing Portal']);
        Project::factory()->create(['client_name' => 'Nova Fitness', 'project_name' => 'Mobile App MVP']);

        $response = $this->getJson('/api/projects?search=realty');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client_name', 'Bright Realty');
    }

    public function test_it_sorts_projects_by_due_date_ascending(): void
    {
        $later = Project::factory()->create(['due_date' => '2026-12-01']);
        $sooner = Project::factory()->create(['due_date' => '2026-06-01']);

        $response = $this->getJson('/api/projects?sort_by=due_date&sort_dir=asc');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $sooner->id)
            ->assertJsonPath('data.1.id', $later->id);
    }

    public function test_it_sorts_projects_by_priority_rank_not_alphabetically(): void
    {
        // Alphabetically this would come back High, Low, Medium - the point
        // of this test is confirming it's ranked Low, Medium, High instead.
        $high = Project::factory()->create(['priority' => 'High']);
        $low = Project::factory()->create(['priority' => 'Low']);
        $medium = Project::factory()->create(['priority' => 'Medium']);

        $response = $this->getJson('/api/projects?sort_by=priority&sort_dir=asc');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $low->id)
            ->assertJsonPath('data.1.id', $medium->id)
            ->assertJsonPath('data.2.id', $high->id);
    }

    public function test_it_sorts_projects_by_status_rank_not_alphabetically(): void
    {
        $completed = Project::factory()->create(['status' => 'Completed']);
        $planning = Project::factory()->create(['status' => 'Planning']);
        $inProgress = Project::factory()->create(['status' => 'In Progress']);
        $onHold = Project::factory()->create(['status' => 'On Hold']);

        $response = $this->getJson('/api/projects?sort_by=status&sort_dir=asc');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $planning->id)
            ->assertJsonPath('data.1.id', $inProgress->id)
            ->assertJsonPath('data.2.id', $onHold->id)
            ->assertJsonPath('data.3.id', $completed->id);
    }
}
