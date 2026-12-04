<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Bug;
use App\Models\Task;
use App\Models\User;

class NotificationService
{
    private const STATUS_LABELS = [
        'todo' => 'To Do',
        'in_progress' => 'In Progress',
        'review' => 'Review',
        'done' => 'Done',
    ];

    public static function notifyPicAssigned(?User $actor, ?int $assigneeId, Bug|Task $ticket): void
    {
        if (! $assigneeId || ($actor && (int) $actor->id === (int) $assigneeId)) {
            return;
        }

        $isBug = $ticket instanceof Bug;
        $label = $isBug ? 'Bug' : 'Tugas';
        $actorName = $actor?->name ?? 'Admin';
        $url = $isBug
            ? route('bugs.index', ['search' => $ticket->title], false)
            : route('tasks.index', ['search' => $ticket->title], false);

        AppNotification::query()->create([
            'user_id' => $assigneeId,
            'type' => AppNotification::TYPE_PIC_ASSIGNED,
            'title' => "Penunjukan PIC {$label}",
            'message' => "{$actorName} menunjuk Anda sebagai PIC untuk {$label} \"{$ticket->title}\".",
            'url' => $url,
        ]);
    }

    public static function notifyHandoverRequested(?User $actor, ?int $approverId, Task $task, string $handoverType = 'transfer'): void
    {
        if (! $approverId || ($actor && (int) $actor->id === (int) $approverId)) {
            return;
        }

        $actorName = $actor?->name ?? 'Rekan tim';
        $message = $handoverType === 'takeover'
            ? "{$actorName} mengajukan permintaan ambil alih tugas \"{$task->title}\"."
            : "{$actorName} mengajukan pengalihan (handover) tugas \"{$task->title}\" kepada Anda.";

        AppNotification::query()->create([
            'user_id' => $approverId,
            'type' => AppNotification::TYPE_HANDOVER_REQUESTED,
            'title' => 'Permintaan Handover Masuk',
            'message' => $message,
            'url' => route('tasks.index', ['search' => $task->title], false),
        ]);
    }

    public static function notifyTaskStatusChanged(?User $actor, Task $task, string $oldStatus, string $newStatus): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $actorName = $actor?->name ?? 'Sistem';
        $oldLabel = self::STATUS_LABELS[$oldStatus] ?? strtoupper($oldStatus);
        $newLabel = self::STATUS_LABELS[$newStatus] ?? strtoupper($newStatus);
        $url = route('kanban.index', [], false);

        $recipientIds = [];

        // 1. Jika tugas punya PIC dan bukan dia yang mengubah status -> beri tahu PIC
        if ($task->assigned_to && (! $actor || (int) $actor->id !== (int) $task->assigned_to)) {
            $recipientIds[] = (int) $task->assigned_to;
        }

        // 2. Jika Developer yang mengubah status -> beri tahu Admin aktif agar terpantau instan
        if ($actor && $actor->isDeveloper()) {
            $adminIds = User::query()
                ->admins()
                ->active()
                ->where('id', '!=', $actor->id)
                ->pluck('id')
                ->all();
            foreach ($adminIds as $adminId) {
                $recipientIds[] = (int) $adminId;
            }
        }

        $recipientIds = array_values(array_unique($recipientIds));
        if ($recipientIds === []) {
            return;
        }

        $now = now();
        $rows = array_map(fn (int $userId) => [
            'user_id' => $userId,
            'type' => AppNotification::TYPE_STATUS_CHANGED,
            'title' => 'Status Tugas Diubah',
            'message' => "{$actorName} mengubah status tugas \"{$task->title}\" dari {$oldLabel} ke {$newLabel}.",
            'url' => $url,
            'created_at' => $now,
            'updated_at' => $now,
        ], $recipientIds);

        AppNotification::query()->insert($rows);
    }

    public static function notifyPasswordResetRequested(User $requester): void
    {
        $adminIds = User::query()
            ->admins()
            ->active()
            ->where('id', '!=', $requester->id)
            ->pluck('id')
            ->all();

        if ($adminIds === []) {
            return;
        }

        $now = now();
        $url = route('admin.accounts.index', ['search' => $requester->email], false);

        $rows = array_map(fn (int $adminId) => [
            'user_id' => $adminId,
            'type' => AppNotification::TYPE_PASSWORD_RESET_REQUESTED,
            'title' => 'Permintaan Reset Password',
            'message' => "{$requester->name} ({$requester->email}) meminta reset password melalui halaman login.",
            'url' => $url,
            'created_at' => $now,
            'updated_at' => $now,
        ], $adminIds);

        AppNotification::query()->insert($rows);
    }

    public static function notifyTeamMemberAddedOrInvited(?User $actor, int $memberUserId, Bug|Task $ticket, bool $directAdded): void
    {
        if ($actor && (int) $actor->id === $memberUserId) {
            return;
        }

        $isBug = $ticket instanceof Bug;
        $label = $isBug ? 'Bug' : 'Tugas';
        $actorName = $actor?->name ?? ($directAdded ? 'Admin' : 'Rekan tim');
        $url = $isBug
            ? route('bugs.index', ['search' => $ticket->title], false)
            : route('tasks.index', ['search' => $ticket->title], false);

        if ($directAdded) {
            AppNotification::query()->create([
                'user_id' => $memberUserId,
                'type' => AppNotification::TYPE_TEAM_ADDED,
                'title' => "Ditambahkan ke Tim {$label}",
                'message' => "{$actorName} menambahkan Anda ke dalam tim untuk {$label} \"{$ticket->title}\".",
                'url' => $url,
            ]);

            return;
        }

        AppNotification::query()->create([
            'user_id' => $memberUserId,
            'type' => AppNotification::TYPE_TEAM_INVITED,
            'title' => "Undangan Tim {$label}",
            'message' => "{$actorName} mengundang Anda bergabung ke tim {$label} \"{$ticket->title}\". Buka tiket untuk menerima atau menolak undangan.",
            'url' => $url,
        ]);
    }
}
