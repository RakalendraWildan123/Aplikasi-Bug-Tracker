<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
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
            'name' => 'Portal Layanan',
            'code' => 'PORT',
            'color' => '#2563eb',
            'status' => 'active',
        ]);
    }

    public function test_admin_assigning_pic_on_task_and_bug_creates_notification(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('tasks.store'), [
                'project_id' => $this->project->id,
                'title' => 'Setup Queue Worker',
                'task_type' => 'feature',
                'status' => 'todo',
                'assigned_to' => $this->devOne->id,
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->postJson(route('bugs.store'), [
                'project_id' => $this->project->id,
                'title' => 'Timeout Ekspor Data',
                'severity' => 'high',
                'status' => 'open',
                'assigned_to' => $this->devOne->id,
            ])
            ->assertCreated();

        $this->actingAs($this->devOne)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'notifications');
    }

    public function test_handover_request_creates_notification_for_target_developer(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Optimasi Query Dashboard',
            'task_type' => 'enhancement',
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->devOne)
            ->postJson(route('tasks.transfer', $task), [
                'target_developer_id' => $this->devTwo->id,
                'note' => 'Tolong lanjutkan bagian frontend.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->devTwo->id,
            'type' => AppNotification::TYPE_HANDOVER_REQUESTED,
        ]);
    }

    public function test_task_status_change_notifies_admin_and_assigned_developer(): void
    {
        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->admin->id,
            'assigned_to' => $this->devOne->id,
            'title' => 'Perbaikan Validasi Form',
            'task_type' => 'maintenance',
            'status' => 'todo',
        ]);

        // Developer memindahkan status -> Admin menerima notifikasi
        $this->actingAs($this->devOne)
            ->patchJson(route('kanban.tasks.update-status', $task), [
                'status' => 'review',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->admin->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
        ]);

        // Admin memindahkan status -> Developer PIC menerima notifikasi
        $this->actingAs($this->admin)
            ->patchJson(route('kanban.tasks.update-status', $task), [
                'status' => 'done',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->devOne->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
        ]);
    }

    public function test_user_can_mark_single_and_all_notifications_as_read_with_authorization(): void
    {
        $n1 = AppNotification::query()->create([
            'user_id' => $this->devOne->id,
            'type' => AppNotification::TYPE_PIC_ASSIGNED,
            'title' => 'Penunjukan PIC',
            'message' => 'Notif 1',
        ]);

        $n2 = AppNotification::query()->create([
            'user_id' => $this->devOne->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'title' => 'Status Tugas',
            'message' => 'Notif 2',
        ]);

        // Developer lain tidak bisa menandai notifikasi devOne
        $this->actingAs($this->devTwo)
            ->postJson(route('notifications.read', $n1))
            ->assertStatus(403);

        // devOne menandai n1 dibaca
        $this->actingAs($this->devOne)
            ->postJson(route('notifications.read', $n1))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // devOne menandai semua dibaca
        $this->actingAs($this->devOne)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($n2->fresh()->read_at);
    }

    public function test_authenticated_page_renders_notification_bell_script(): void
    {
        $this->actingAs($this->devOne)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('app-notification-bell-btn', false);
    }

    public function test_user_can_delete_single_and_all_notifications_with_authorization(): void
    {
        $n1 = AppNotification::query()->create([
            'user_id' => $this->devOne->id,
            'type' => AppNotification::TYPE_PIC_ASSIGNED,
            'title' => 'Penunjukan PIC',
            'message' => 'Notif Hapus 1',
        ]);

        $n2 = AppNotification::query()->create([
            'user_id' => $this->devOne->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'title' => 'Status Tugas',
            'message' => 'Notif Hapus 2',
        ]);

        $nOther = AppNotification::query()->create([
            'user_id' => $this->devTwo->id,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'title' => 'Notif Dev Two',
            'message' => 'Milik devTwo',
        ]);

        // Developer lain tidak bisa menghapus notifikasi devOne
        $this->actingAs($this->devTwo)
            ->deleteJson(route('notifications.destroy', $n1))
            ->assertStatus(403);

        // devOne menghapus n1
        $this->actingAs($this->devOne)
            ->deleteJson(route('notifications.destroy', $n1))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertDatabaseMissing('notifications', ['id' => $n1->id]);

        // devOne menghapus semua notifikasinya (milik devTwo tetap aman)
        $this->actingAs($this->devOne)
            ->deleteJson(route('notifications.destroy-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertDatabaseMissing('notifications', ['id' => $n2->id]);
        $this->assertDatabaseHas('notifications', ['id' => $nOther->id]);
    }
}
