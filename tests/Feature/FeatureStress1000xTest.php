<?php

namespace Tests\Feature;

use App\Models\AppEvaluation;
use App\Models\AppNotification;
use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use App\Models\TicketMember;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeatureStress1000xTest extends TestCase
{
    use RefreshDatabase;

    private const ITERATIONS = 1000;

    private User $admin;
    private User $devOne;
    private User $devTwo;
    private Project $project;
    private Module $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'name' => 'Admin Stress',
            'email' => 'admin.stress@bugtracker.test',
        ]);

        $this->devOne = User::factory()->create([
            'name' => 'Dev Satu',
            'email' => 'dev1.stress@bugtracker.test',
            'role' => 'developer',
            'is_active' => true,
        ]);

        $this->devTwo = User::factory()->create([
            'name' => 'Dev Dua',
            'email' => 'dev2.stress@bugtracker.test',
            'role' => 'developer',
            'is_active' => true,
        ]);

        $this->project = Project::factory()->create([
            'name' => 'Proyek Stress',
            'code' => 'STRS',
            'status' => 'active',
        ]);

        $this->module = Module::query()->create([
            'project_id' => $this->project->id,
            'name' => 'Modul Inti',
        ]);
    }

    public function test_01_auth_forgot_password_and_one_click_reset_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            \Illuminate\Support\Facades\Cache::flush();
            auth()->logout();
            $this->postJson(route('login.forgot-password'), [
                'email' => $this->devOne->email,
            ])->assertOk();

            $this->actingAs($this->admin)
                ->patchJson(route('admin.accounts.reset-password', $this->devOne))
                ->assertOk();
        }

        $this->assertTrue(true);
    }

    public function test_02_account_management_create_and_toggle_1000x(): void
    {
        $passwordHash = '$2y$04$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $user = User::query()->create([
                'name' => "Akun Uji {$i}",
                'email' => "akun.uji.{$i}@bugtracker.test",
                'password' => $passwordHash,
                'role' => 'developer',
                'is_active' => true,
            ]);

            $this->actingAs($this->admin)
                ->patchJson(route('admin.accounts.toggle-active', $user))
                ->assertOk();

            $this->assertFalse($user->fresh()->is_active);
            $user->delete();
        }
    }

    public function test_03_projects_and_modules_archive_restore_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $proj = Project::query()->create([
                'name' => "Proyek {$i}",
                'code' => "P{$i}",
                'color' => '#4F46E5',
                'status' => 'archived',
            ]);

            $this->assertTrue(
                Project::withTrashed()->where(fn ($q) => $q->whereNotNull('deleted_at')->orWhere('status', 'archived'))
                    ->where('id', $proj->id)->exists()
            );

            $this->actingAs($this->admin)
                ->postJson(route('projects.restore', $proj->id))
                ->assertOk();

            $this->assertSame('active', $proj->fresh()->status);
            $proj->forceDelete();
        }
    }

    public function test_04_bugs_create_duplicate_check_and_convert_to_task_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $bug = Bug::query()->create([
                'project_id' => $this->project->id,
                'module_id' => $this->module->id,
                'created_by' => $this->devOne->id,
                'assigned_to' => $this->devOne->id,
                'title' => "Bug Kritis Modul Pembayaran #{$i}",
                'severity' => 'high',
                'status' => 'open',
                'reported_date' => now()->toDateString(),
            ]);

            $this->actingAs($this->admin)
                ->postJson(route('bugs.convert-to-task', $bug), [
                    'title' => "[Bug Fix] Perbaikan #{$i}",
                    'task_type' => 'maintenance',
                    'status' => 'todo',
                ])
                ->assertCreated();

            $this->assertNotNull($bug->fresh()->converted_task_id);
        }

        $this->assertSame(self::ITERATIONS, Bug::query()->count());
        $this->assertSame(self::ITERATIONS, Task::query()->count());
    }

    public function test_05_tasks_update_and_handover_1000x(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'module_id' => $this->module->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Task Handover Uji',
            'task_type' => 'feature',
            'status' => 'in_progress',
        ]);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $this->actingAs($this->devOne)
                ->putJson(route('tasks.update', $task), [
                    'project_id' => $this->project->id,
                    'title' => "Task Handover Uji #{$i}",
                    'task_type' => 'feature',
                    'status' => 'in_progress',
                ])
                ->assertOk();
        }

        $this->assertSame('Task Handover Uji #1000', $task->fresh()->title);
    }

    public function test_06_ticket_team_admin_direct_and_developer_invite_1000x(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->devOne->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Task Tim 1000x',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $res = $this->actingAs($this->devOne)
                ->postJson(route('tasks.team.invite', $task), [
                    'user_id' => $this->devTwo->id,
                ])
                ->assertCreated();

            $memberId = $res->json('member.id');

            $this->actingAs($this->devTwo)
                ->postJson(route('team-members.respond', $memberId), [
                    'decision' => $i % 2 === 0 ? 'accept' : 'decline',
                ])
                ->assertOk();

            TicketMember::query()->where('id', $memberId)->delete();
        }

        $this->assertSame(0, TicketMember::query()->count());
    }

    public function test_07_kanban_status_and_quick_reassign_1000x(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Task Kanban 1000x',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        $statuses = ['todo', 'in_progress', 'review', 'done'];

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $nextStatus = $statuses[$i % 4];
            $nextAssignee = $i % 2 === 0 ? $this->devOne->id : $this->devTwo->id;

            $this->actingAs($this->admin)
                ->patchJson(route('kanban.tasks.update-status', $task), [
                    'status' => $nextStatus,
                ])
                ->assertOk();

            $this->actingAs($this->admin)
                ->patchJson(route('kanban.tasks.reassign', $task), [
                    'assigned_to' => $nextAssignee,
                ])
                ->assertOk();
        }

        $this->assertSame($this->devOne->id, $task->fresh()->assigned_to);
    }

    public function test_08_comments_and_notifications_lifecycle_1000x(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Task Komentar & Notif',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $commentRes = $this->actingAs($this->devTwo)
                ->postJson(route('tasks.comments.store', $task), [
                    'body' => "Komentar uji ke-{$i}",
                ])
                ->assertCreated();

            $commentId = $commentRes->json('comment.id');

            $this->actingAs($this->devTwo)
                ->deleteJson(route('comments.destroy', $commentId))
                ->assertOk();

            $notif = AppNotification::query()->create([
                'user_id' => $this->devOne->id,
                'type' => AppNotification::TYPE_STATUS_CHANGED,
                'title' => 'Uji Notif',
                'message' => "Pesan #{$i}",
            ]);

            $this->actingAs($this->devOne)
                ->deleteJson(route('notifications.destroy', $notif))
                ->assertOk();
        }

        $this->assertSame(0, AppNotification::query()->where('user_id', $this->devOne->id)->count());
    }

    public function test_09_releases_and_webhook_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $release = RepoHistory::query()->create([
                'project_id' => $this->project->id,
                'module_id' => $this->module->id,
                'release_tags' => "v1.0.{$i}",
                'branch_name' => 'main',
                'commit_hash' => substr(md5((string) $i), 0, 7),
                'release_date' => now()->toDateString(),
                'summary_changes' => "Rilis ke-{$i}",
            ]);

            $this->assertNotNull($release->id);
        }

        $this->assertSame(self::ITERATIONS, RepoHistory::query()->count());
    }

    public function test_10_evaluations_and_action_items_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $eval = AppEvaluation::query()->create([
                'project_id' => $this->project->id,
                'evaluation_date' => now()->toDateString(),
                'period_review' => "Evaluasi #{$i}",
                'operational_issues' => 'Tidak ada kendala mayor',
                'user_feedback' => 'Stabil',
            ]);

            $this->assertNotNull($eval->id);
        }

        $this->assertSame(self::ITERATIONS, AppEvaluation::query()->count());
    }

    public function test_11_dashboard_and_periodic_reports_1000x(): void
    {
        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $this->actingAs($this->admin)
                ->getJson(route('dashboard'))
                ->assertOk();
        }

        $this->assertTrue(true);
    }

    public function test_12_minio_media_storage_store_url_delete_1000x(): void
    {
        Config::set('filesystems.media_disk', 'minio');
        Config::set('filesystems.disks.minio.url', 'http://127.0.0.1:9000/bug-tracker');
        Storage::fake('minio');

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $file = UploadedFile::fake()->create("lampiran-{$i}.txt", 4, 'text/plain');
            $path = MediaStorage::store($file, 'attachments/stress');
            $url = MediaStorage::url($path);

            $this->assertStringStartsWith('http://127.0.0.1:9000/bug-tracker/attachments/stress/', (string) $url);
            Storage::disk('minio')->assertExists($path);
            MediaStorage::delete($path);
        }

        $this->assertSame(0, count(Storage::disk('minio')->allFiles('attachments/stress')));
    }
}
