<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyTicketReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bugs_tasks_and_kanban_pages_render_one_click_copy_ticket_and_commit_buttons(): void
    {
        $dev = User::factory()->create([
            'role' => 'developer',
            'is_active' => true,
        ]);

        $project = Project::query()->create([
            'name' => 'Core App',
            'code' => 'CORE',
            'color' => '#2563eb',
            'status' => 'active',
        ]);

        $bug = Bug::query()->create([
            'project_id' => $project->id,
            'created_by' => $dev->id,
            'assigned_to' => $dev->id,
            'title' => 'Perbaiki login',
            'severity' => 'high',
            'status' => 'open',
            'reported_date' => now()->toDateString(),
        ]);

        $task = Task::query()->create([
            'project_id' => $project->id,
            'created_by' => $dev->id,
            'assigned_to' => $dev->id,
            'title' => 'Buat halaman profil',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        $bugCode = 'BUG-' . str_pad((string) $bug->id, 3, '0', STR_PAD_LEFT);
        $taskCode = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);

        $this->actingAs($dev)
            ->get(route('bugs.index'))
            ->assertOk()
            ->assertSee($bugCode)
            ->assertSee("[FIX] #{$bugCode}: Perbaiki login");

        $this->actingAs($dev)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee($taskCode)
            ->assertSee("[FEAT] #{$taskCode}: Buat halaman profil");

        $this->actingAs($dev)
            ->get(route('kanban.index'))
            ->assertOk()
            ->assertSee($taskCode)
            ->assertSee("[FEAT] #{$taskCode}: Buat halaman profil");
    }
}
