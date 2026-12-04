<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\TicketMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_bug_with_direct_pic_and_immediate_accepted_team_members(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->create(['name' => 'PIC Dev']);
        $member1 = User::factory()->create(['name' => 'Anggota Satu']);
        $member2 = User::factory()->create(['name' => 'Anggota Dua']);
        $project = Project::factory()->create();

        $response = $this->actingAs($admin)->postJson('/bugs', [
            'project_id' => $project->id,
            'assigned_to' => $pic->id,
            'team_member_ids' => [$member1->id, $member2->id, $pic->id],
            'title' => 'Bug Checkout Gagal',
            'severity' => 'high',
            'status' => 'open',
        ]);

        $response->assertCreated();
        $bug = Bug::query()->where('title', 'Bug Checkout Gagal')->firstOrFail();

        $this->assertSame($pic->id, $bug->assigned_to);
        $this->assertDatabaseHas('ticket_members', [
            'memberable_type' => Bug::class,
            'memberable_id' => $bug->id,
            'user_id' => $member1->id,
            'status' => TicketMember::STATUS_ACCEPTED,
        ]);
        $this->assertDatabaseHas('ticket_members', [
            'memberable_type' => Bug::class,
            'memberable_id' => $bug->id,
            'user_id' => $member2->id,
            'status' => TicketMember::STATUS_ACCEPTED,
        ]);
        // PIC utama tidak diduplikasi sebagai anggota tim terpisah
        $this->assertDatabaseMissing('ticket_members', [
            'memberable_type' => Bug::class,
            'memberable_id' => $bug->id,
            'user_id' => $pic->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $member1->id,
            'type' => AppNotification::TYPE_TEAM_ADDED,
        ]);
    }

    public function test_admin_can_add_team_member_directly_to_existing_task_without_pending_invitation(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->create();
        $member = User::factory()->create();
        $project = Project::factory()->create();

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'assigned_to' => $pic->id,
        ]);

        $response = $this->actingAs($admin)->postJson("/tasks/{$task->id}/team", [
            'user_id' => $member->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('member.status', TicketMember::STATUS_ACCEPTED);
        $this->assertTrue($task->fresh()->isTeamCollaborator($member));
    }

    public function test_developer_creating_task_and_inviting_peer_creates_pending_invitation_until_accepted(): void
    {
        $dev1 = User::factory()->create(['name' => 'Dev Pertama']);
        $dev2 = User::factory()->create(['name' => 'Dev Kedua']);
        $project = Project::factory()->create();

        $createResponse = $this->actingAs($dev1)->postJson('/tasks', [
            'project_id' => $project->id,
            'title' => 'Integrasi Payment Gateway',
            'task_type' => 'feature',
            'status' => 'todo',
            'team_member_ids' => [$dev2->id],
        ]);

        $createResponse->assertCreated();
        $task = Task::query()->where('title', 'Integrasi Payment Gateway')->firstOrFail();

        $member = TicketMember::query()
            ->where('memberable_type', Task::class)
            ->where('memberable_id', $task->id)
            ->where('user_id', $dev2->id)
            ->firstOrFail();

        $this->assertSame(TicketMember::STATUS_PENDING, $member->status);
        $this->assertFalse($task->isTeamCollaborator($dev2));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $dev2->id,
            'type' => AppNotification::TYPE_TEAM_INVITED,
        ]);

        // Dev2 menerima undangan -> resmi bergabung sebagai tim
        $acceptResponse = $this->actingAs($dev2)->postJson("/team-members/{$member->id}/respond", [
            'decision' => 'accept',
        ]);

        $acceptResponse->assertOk();
        $acceptResponse->assertJsonPath('member.status', TicketMember::STATUS_ACCEPTED);
        $this->assertTrue($task->fresh()->isTeamCollaborator($dev2));
    }

    public function test_developer_declining_bug_team_invitation_does_not_join_team_or_grant_collaboration(): void
    {
        $dev1 = User::factory()->create();
        $dev2 = User::factory()->create();
        $project = Project::factory()->create();

        $bug = Bug::factory()->create([
            'project_id' => $project->id,
            'created_by' => $dev1->id,
            'assigned_to' => $dev1->id,
        ]);

        $inviteResponse = $this->actingAs($dev1)->postJson("/bugs/{$bug->id}/team", [
            'user_id' => $dev2->id,
        ]);
        $inviteResponse->assertCreated();
        $memberId = $inviteResponse->json('member.id');

        $declineResponse = $this->actingAs($dev2)->postJson("/team-members/{$memberId}/respond", [
            'decision' => 'decline',
        ]);

        $declineResponse->assertOk();
        $declineResponse->assertJsonPath('member.status', TicketMember::STATUS_DECLINED);
        $this->assertFalse($bug->fresh()->isTeamCollaborator($dev2));
    }

    public function test_accepted_team_member_can_update_task_move_kanban_status_and_see_in_my_tasks(): void
    {
        $dev1 = User::factory()->create();
        $dev2 = User::factory()->create();
        $outsider = User::factory()->create();
        $project = Project::factory()->create();

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'created_by' => $dev1->id,
            'assigned_to' => $dev1->id,
            'title' => 'Optimasi Query Dashboard',
            'task_type' => 'feature',
            'status' => 'todo',
        ]);

        $task->teamMembers()->create([
            'user_id' => $dev2->id,
            'invited_by' => $dev1->id,
            'status' => TicketMember::STATUS_ACCEPTED,
            'responded_at' => now(),
        ]);

        // Outsider tetap ditolak (403)
        $this->actingAs($outsider)->patchJson("/kanban/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ])->assertForbidden();

        // Anggota tim yang menerima undangan bisa memindahkan status Kanban dan mengedit task
        $this->actingAs($dev2)->patchJson("/kanban/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ])->assertOk();

        $this->actingAs($dev2)->putJson("/tasks/{$task->id}", [
            'project_id' => $project->id,
            'title' => 'Optimasi Query Dashboard v2',
            'task_type' => 'feature',
            'status' => 'review',
        ])->assertOk();

        // Tab "Task Saya" menampilkan task di mana dev2 adalah anggota tim yang diterima
        $myTasksResponse = $this->actingAs($dev2)->getJson('/tasks?tab=my_tasks');
        $myTasksResponse->assertOk();
        $myTasksResponse->assertJsonPath('my_tasks_count', 1);
    }

    public function test_unauthorized_developer_cannot_invite_or_respond_to_someone_elses_invitation(): void
    {
        $dev1 = User::factory()->create();
        $dev2 = User::factory()->create();
        $outsider = User::factory()->create();
        $project = Project::factory()->create();

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'created_by' => $dev1->id,
            'assigned_to' => $dev1->id,
        ]);

        // Outsider tidak berhak mengundang anggota ke task dev1
        $this->actingAs($outsider)->postJson("/tasks/{$task->id}/team", [
            'user_id' => $dev2->id,
        ])->assertForbidden();

        // Dev1 mengundang dev2
        $inviteResponse = $this->actingAs($dev1)->postJson("/tasks/{$task->id}/team", [
            'user_id' => $dev2->id,
        ]);
        $inviteResponse->assertCreated();
        $memberId = $inviteResponse->json('member.id');

        // Outsider tidak berhak menerima/menolak undangan milik dev2
        $this->actingAs($outsider)->postJson("/team-members/{$memberId}/respond", [
            'decision' => 'accept',
        ])->assertForbidden();
    }
}
