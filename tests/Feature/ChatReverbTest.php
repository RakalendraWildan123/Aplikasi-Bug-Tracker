<?php

namespace Tests\Feature;

use App\Events\AppNotificationCreated;
use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageSent;
use App\Events\ChatMessageUpdated;
use App\Events\KanbanBoardUpdated;
use App\Events\TicketCommentDeleted;
use App\Events\TicketCommentSent;
use App\Models\AppNotification;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChatReverbTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_chat(): void
    {
        $this->get('/chat')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_chat_page_and_sidebar_link(): void
    {
        $dev = User::factory()->create(['role' => 'developer', 'name' => 'Dev Chat']);

        $response = $this->actingAs($dev)->get('/chat');

        $response->assertOk();
        $response->assertSee('Chat Tim (Real-Time)');
        $response->assertSee('Obrolan Tim (Umum)');
        $response->assertSee('Laravel Reverb');
    }

    public function test_user_can_send_team_chat_message_and_broadcast_event(): void
    {
        Event::fake([ChatMessageSent::class]);

        $dev = User::factory()->create(['role' => 'developer', 'name' => 'Dev Pengirim']);

        $response = $this->actingAs($dev)->postJson('/chat/messages', [
            'message' => 'Halo tim, update bug login sudah selesai.',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('message.message', 'Halo tim, update bug login sudah selesai.');

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $dev->id,
            'recipient_id' => null,
            'message' => 'Halo tim, update bug login sudah selesai.',
        ]);

        Event::assertDispatched(ChatMessageSent::class, function (ChatMessageSent $event) use ($dev) {
            return (int) $event->chatMessage->user_id === (int) $dev->id
                && $event->chatMessage->recipient_id === null;
        });
    }

    public function test_users_can_exchange_direct_messages_and_fetch_only_their_thread(): void
    {
        Event::fake([ChatMessageSent::class]);

        $admin = User::factory()->admin()->create(['name' => 'Admin A']);
        $dev1 = User::factory()->create(['role' => 'developer', 'name' => 'Dev B']);
        $dev2 = User::factory()->create(['role' => 'developer', 'name' => 'Dev C']);

        $this->actingAs($dev1)->postJson('/chat/messages', [
            'recipient_id' => $admin->id,
            'message' => 'Pesan privat ke Admin',
        ])->assertCreated();

        $this->actingAs($dev2)->postJson('/chat/messages', [
            'recipient_id' => $admin->id,
            'message' => 'Pesan rahasia Dev C',
        ])->assertCreated();

        $res = $this->actingAs($dev1)->getJson("/chat/messages?with={$admin->id}");
        $res->assertOk();
        $res->assertJsonCount(1, 'messages');
        $res->assertJsonPath('messages.0.message', 'Pesan privat ke Admin');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'chat_dm',
            'title' => 'Pesan DM Baru dari Dev B',
            'url' => route('chat.index', ['with' => $dev1->id]),
        ]);
    }

    public function test_only_owner_or_admin_can_delete_chat_message(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create(['role' => 'developer']);
        $other = User::factory()->create(['role' => 'developer']);

        $msg = ChatMessage::query()->create([
            'user_id' => $owner->id,
            'message' => 'Pesan uji hapus',
        ]);

        $this->actingAs($other)->deleteJson("/chat/messages/{$msg->id}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/chat/messages/{$msg->id}")->assertOk();
        $this->assertDatabaseMissing('chat_messages', ['id' => $msg->id]);
    }

    public function test_user_can_reply_edit_own_message_and_forward_message(): void
    {
        Event::fake([ChatMessageSent::class, ChatMessageUpdated::class, ChatMessageDeleted::class]);

        $admin = User::factory()->admin()->create(['name' => 'Admin Target']);
        $dev = User::factory()->create(['role' => 'developer', 'name' => 'Dev Pengirim']);

        $original = ChatMessage::query()->create([
            'user_id' => $dev->id,
            'message' => 'Pesan awal',
        ]);

        // Reply
        $replyRes = $this->actingAs($admin)->postJson('/chat/messages', [
            'message' => 'Balasan admin',
            'reply_to_id' => $original->id,
        ]);
        $replyRes->assertCreated();
        $replyRes->assertJsonPath('message.reply_to.id', $original->id);
        $replyRes->assertJsonPath('message.reply_to.sender_name', 'Dev Pengirim');

        // Edit (only owner)
        $this->actingAs($admin)->putJson("/chat/messages/{$original->id}", [
            'message' => 'Edit paksa',
        ])->assertForbidden();

        $editRes = $this->actingAs($dev)->putJson("/chat/messages/{$original->id}", [
            'message' => 'Pesan sudah diedit',
        ]);
        $editRes->assertOk();
        $editRes->assertJsonPath('message.message', 'Pesan sudah diedit');
        $editRes->assertJsonPath('message.is_edited', true);
        Event::assertDispatched(ChatMessageUpdated::class);

        // Forward to Admin DM
        $fwdRes = $this->actingAs($dev)->postJson("/chat/messages/{$original->id}/forward", [
            'recipient_id' => $admin->id,
        ]);
        $fwdRes->assertCreated();
        $fwdRes->assertJsonPath('message.is_forwarded', true);
        $fwdRes->assertJsonPath('message.recipient_id', $admin->id);
        $fwdRes->assertJsonPath('message.message', 'Pesan sudah diedit');
    }

    public function test_task_comment_dispatches_reverb_broadcast_events(): void
    {
        Event::fake([TicketCommentSent::class, TicketCommentDeleted::class]);

        $admin = User::factory()->admin()->create();
        $project = Project::query()->create([
            'name' => 'Proyek Reverb',
            'code' => 'PRV',
            'color' => '#4F46E5',
            'status' => 'active',
        ]);
        $task = Task::query()->create([
            'project_id' => $project->id,
            'title' => 'Uji Komentar Kanban',
            'type' => 'feature',
            'status' => 'todo',
            'assigned_to' => $admin->id,
        ]);

        $storeRes = $this->actingAs($admin)->postJson("/tasks/{$task->id}/comments", [
            'body' => 'Komentar real-time di Kanban!',
        ]);
        $storeRes->assertCreated();
        $commentId = $storeRes->json('comment.id');

        Event::assertDispatched(TicketCommentSent::class, function (TicketCommentSent $event) use ($task) {
            return $event->commentableType === 'Task'
                && $event->commentableId === (int) $task->id
                && ($event->comment['body'] ?? '') === 'Komentar real-time di Kanban!';
        });

        $this->actingAs($admin)->deleteJson("/comments/{$commentId}")->assertOk();

        Event::assertDispatched(TicketCommentDeleted::class, function (TicketCommentDeleted $event) use ($task, $commentId) {
            return $event->commentableType === 'Task'
                && $event->commentableId === (int) $task->id
                && $event->commentId === (int) $commentId;
        });
    }

    public function test_notification_and_kanban_status_dispatch_reverb_events(): void
    {
        Event::fake([AppNotificationCreated::class, KanbanBoardUpdated::class]);

        $admin = User::factory()->admin()->create(['name' => 'Admin Kanban']);
        $project = Project::query()->create([
            'name' => 'Proyek Kanban Reverb',
            'code' => 'PKR',
            'color' => '#4F46E5',
            'status' => 'active',
        ]);
        $task = Task::query()->create([
            'project_id' => $project->id,
            'title' => 'Kartu Real-Time',
            'type' => 'feature',
            'status' => 'todo',
            'assigned_to' => $admin->id,
        ]);

        AppNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'info',
            'title' => 'Uji Notif Reverb',
            'message' => 'Notifikasi masuk real-time.',
        ]);

        Event::assertDispatched(AppNotificationCreated::class, function (AppNotificationCreated $event) use ($admin) {
            return (int) $event->notification->user_id === (int) $admin->id;
        });

        $this->actingAs($admin)->patchJson("/kanban/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ])->assertOk();

        Event::assertDispatched(KanbanBoardUpdated::class, function (KanbanBoardUpdated $event) use ($task, $admin) {
            return $event->action === 'status_changed'
                && $event->taskId === (int) $task->id
                && $event->status === 'in_progress'
                && $event->actorId === (int) $admin->id;
        });
    }
}
