<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateCheckAndQuickSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_duplicate_returns_similar_open_bugs_and_excludes_resolved(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $openBug = Bug::factory()->create([
            'project_id' => $project->id,
            'title' => 'Error cetak PDF laporan bulanan',
            'status' => 'open',
        ]);

        $resolvedBug = Bug::factory()->create([
            'project_id' => $project->id,
            'title' => 'Error cetak PDF sudah beres',
            'status' => 'resolved',
        ]);

        $response = $this->actingAs($user)
            ->getJson(route('bugs.check-duplicate', [
                'title' => 'Gagal cetak PDF laporan',
                'project_id' => $project->id,
            ]));

        $response->assertOk();
        $matches = $response->json('matches');

        $this->assertCount(1, $matches);
        $this->assertSame($openBug->id, $matches[0]['id']);
        $this->assertSame('BUG-' . str_pad((string) $openBug->id, 3, '0', STR_PAD_LEFT), $matches[0]['code']);
        $this->assertNotSame($resolvedBug->id, $matches[0]['id']);
    }

    public function test_quick_search_finds_bugs_tasks_and_releases_by_ticket_code_or_keyword(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['code' => 'CORE']);

        $bug = Bug::factory()->create([
            'project_id' => $project->id,
            'title' => 'Validasi login gagal',
            'status' => 'open',
        ]);

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'title' => 'Implementasi webhook git',
            'status' => 'in_progress',
        ]);

        $release = RepoHistory::create([
            'project_id' => $project->id,
            'release_date' => now()->toDateString(),
            'release_tags' => 'v2.4.0',
            'branch_name' => 'main',
            'commit_hash' => 'abc1234567890',
            'summary_changes' => 'Rilis fitur baru',
        ]);

        $bugCode = 'BUG-' . str_pad((string) $bug->id, 3, '0', STR_PAD_LEFT);
        $this->actingAs($user)
            ->getJson(route('quick-search', ['q' => $bugCode]))
            ->assertOk()
            ->assertJsonFragment(['type' => 'Bug', 'code' => $bugCode]);

        $taskCode = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);
        $this->actingAs($user)
            ->getJson(route('quick-search', ['q' => $taskCode]))
            ->assertOk()
            ->assertJsonFragment(['type' => 'Task', 'code' => $taskCode]);

        $this->actingAs($user)
            ->getJson(route('quick-search', ['q' => $release->release_tags]))
            ->assertOk()
            ->assertJsonFragment(['type' => 'Rilis', 'code' => 'v2.4.0']);
    }
}
