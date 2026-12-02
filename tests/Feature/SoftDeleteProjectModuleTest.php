<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftDeleteProjectModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Master',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_deleting_project_soft_deletes_and_preserves_bugs_tasks_and_releases(): void
    {
        $project = Project::query()->create([
            'name' => 'Aplikasi Keuangan',
            'code' => 'FIN',
            'color' => '#0f172a',
            'status' => 'active',
        ]);

        $module = Module::query()->create([
            'project_id' => $project->id,
            'name' => 'Modul Jurnal',
        ]);

        $bug = Bug::query()->create([
            'project_id' => $project->id,
            'module_id' => $module->id,
            'created_by' => $this->admin->id,
            'title' => 'Saldo tidak sinkron',
            'severity' => 'high',
            'status' => 'resolved',
            'reported_date' => now()->toDateString(),
        ]);

        $task = Task::query()->create([
            'project_id' => $project->id,
            'module_id' => $module->id,
            'created_by' => $this->admin->id,
            'title' => 'Ekspor neraca',
            'task_type' => 'feature',
            'status' => 'done',
        ]);

        $release = RepoHistory::query()->create([
            'project_id' => $project->id,
            'release_tags' => 'v1.4.0',
            'branch_name' => 'main',
            'commit_hash' => 'abc1234',
            'release_date' => now()->toDateString(),
            'summary_changes' => 'Rilis modul jurnal',
        ]);

        // Hapus proyek -> soft delete, bukan hapus permanen
        $this->actingAs($this->admin)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('bugs', ['id' => $bug->id, 'project_id' => $project->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'project_id' => $project->id]);
        $this->assertDatabaseHas('repo_histories', ['id' => $release->id, 'project_id' => $project->id]);

        // Relasi riwayat tetap dapat mengakses nama proyek tanpa error
        $this->assertSame('Aplikasi Keuangan', $bug->fresh()->project?->name);
        $this->assertSame('Aplikasi Keuangan', $task->fresh()->project?->name);
        $this->assertSame('Aplikasi Keuangan', $release->fresh()->project?->name);

        // Halaman bug & riwayat rilis tetap bisa dirender tanpa error
        $this->actingAs($this->admin)->get(route('bugs.index'))->assertOk()->assertSee('Aplikasi Keuangan');
        $this->actingAs($this->admin)->get(route('releases.index'))->assertOk()->assertSee('Aplikasi Keuangan');

        // Proyek muncul di tab Arsip dan bisa dipulihkan kembali
        $this->actingAs($this->admin)
            ->get(route('projects.index', ['trashed' => 1]))
            ->assertOk()
            ->assertSee('Aplikasi Keuangan');

        $this->actingAs($this->admin)
            ->post(route('projects.restore', $project->id))
            ->assertRedirect(route('projects.index'));

        $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_deleting_module_soft_deletes_and_preserves_bug_and_task_history(): void
    {
        $project = Project::query()->create([
            'name' => 'Portal HR',
            'code' => 'HRD',
            'color' => '#2563eb',
            'status' => 'active',
        ]);

        $module = Module::query()->create([
            'project_id' => $project->id,
            'name' => 'Modul Presensi',
        ]);

        $bug = Bug::query()->create([
            'project_id' => $project->id,
            'module_id' => $module->id,
            'created_by' => $this->admin->id,
            'title' => 'Lokasi GPS tidak terbaca',
            'severity' => 'medium',
            'status' => 'open',
            'reported_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin)
            ->delete(route('modules.destroy', $module))
            ->assertRedirect(route('modules.index'));

        $this->assertSoftDeleted('modules', ['id' => $module->id]);
        $this->assertDatabaseHas('bugs', ['id' => $bug->id, 'module_id' => $module->id]);
        $this->assertSame('Modul Presensi', $bug->fresh()->module?->name);

        $this->actingAs($this->admin)->get(route('bugs.index'))->assertOk()->assertSee('Modul Presensi');

        $this->actingAs($this->admin)
            ->get(route('modules.index', ['trashed' => 1]))
            ->assertOk()
            ->assertSee('Modul Presensi');

        $this->actingAs($this->admin)
            ->post(route('modules.restore', $module->id))
            ->assertRedirect(route('modules.index'));

        $this->assertNotSoftDeleted('modules', ['id' => $module->id]);
    }
}
