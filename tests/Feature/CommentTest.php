<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $devOne;
    private User $devTwo;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Tim',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->devOne = User::factory()->create([
            'name' => 'Developer Satu',
            'role' => 'developer',
            'role_title' => 'Backend',
            'is_active' => true,
        ]);

        $this->devTwo = User::factory()->create([
            'name' => 'Developer Dua',
            'role' => 'developer',
            'role_title' => 'Frontend',
            'is_active' => true,
        ]);

        $this->project = Project::query()->create([
            'name' => 'Sistem Internal',
            'code' => 'SYS',
            'color' => '#2563eb',
            'status' => 'active',
        ]);
    }

    public function test_admin_and_developer_can_comment_and_list_on_bug(): void
    {
        $bug = Bug::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->devOne->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Error ekspor PDF laporan',
            'severity' => 'high',
            'status' => 'in_progress',
            'reported_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->devOne)
            ->postJson(route('bugs.comments.store', $bug), [
                'body' => 'Apakah format tanggalnya perlu ikut zona WIB?',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('comment.user_name', 'Developer Satu')
            ->assertJsonPath('comment.user_role_label', 'Backend');

        $this->actingAs($this->admin)
            ->postJson(route('bugs.comments.store', $bug), [
                'body' => 'Ya, gunakan WIB agar sesuai dengan rekap harian.',
            ])
            ->assertCreated()
            ->assertJsonPath('comment.user_role_label', 'Admin');

        $this->actingAs($this->devTwo)
            ->getJson(route('bugs.comments.index', $bug))
            ->assertOk()
            ->assertJsonCount(2, 'comments')
            ->assertJsonPath('comments.0.body', 'Apakah format tanggalnya perlu ikut zona WIB?')
            ->assertJsonPath('comments.1.body', 'Ya, gunakan WIB agar sesuai dengan rekap harian.');
    }

    public function test_admin_and_developer_can_comment_and_list_on_task(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Integrasi Webhook GitHub',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('tasks.comments.store', $task), [
                'body' => 'Pastikan secret signature divalidasi.',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->actingAs($this->devOne)
            ->getJson(route('tasks.comments.index', $task))
            ->assertOk()
            ->assertJsonCount(1, 'comments')
            ->assertJsonPath('comments.0.body', 'Pastikan secret signature divalidasi.');
    }

    public function test_empty_or_whitespace_comment_is_rejected(): void
    {
        $bug = Bug::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->devOne->id,
            'title' => 'Validasi form kosong',
            'severity' => 'low',
            'status' => 'open',
            'reported_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->devOne)
            ->postJson(route('bugs.comments.store', $bug), ['body' => '   '])
            ->assertStatus(422);
    }

    public function test_comment_deletion_permissions(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Refactor API Auth',
            'task_type' => 'refactor',
            'status' => 'in_progress',
        ]);

        $comment = Comment::query()->create([
            'commentable_type' => Task::class,
            'commentable_id' => $task->id,
            'user_id' => $this->devOne->id,
            'body' => 'Saya cek token refresh dulu.',
        ]);

        // Developer lain tidak boleh menghapus komentar milik devOne
        $this->actingAs($this->devTwo)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertStatus(403);

        // Pemilik komentar boleh menghapus komentarnya sendiri
        $this->actingAs($this->devOne)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);

        // Admin boleh menghapus komentar milik developer
        $commentByDev = Comment::query()->create([
            'commentable_type' => Task::class,
            'commentable_id' => $task->id,
            'user_id' => $this->devTwo->id,
            'body' => 'Catatan sementara.',
        ]);

        $this->actingAs($this->admin)
            ->deleteJson(route('comments.destroy', $commentByDev))
            ->assertOk();

        $this->assertDatabaseMissing('comments', ['id' => $commentByDev->id]);
    }

    public function test_ticket_pages_render_discussion_section(): void
    {
        $this->actingAs($this->devOne)
            ->get(route('bugs.index'))
            ->assertOk()
            ->assertSee('Diskusi &amp; Komentar', false);

        $this->actingAs($this->devOne)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Diskusi &amp; Komentar', false);

        $this->actingAs($this->devOne)
            ->get(route('kanban.index'))
            ->assertOk()
            ->assertSee('Diskusi &amp; Komentar', false);
    }
}
