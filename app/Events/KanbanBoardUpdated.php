<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KanbanBoardUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $action,
        public int $taskId,
        public ?string $status,
        public ?string $oldStatus,
        public string $title,
        public int $actorId,
        public string $actorName
    ) {
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('kanban-board'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'kanban.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'task_id' => $this->taskId,
            'status' => $this->status,
            'old_status' => $this->oldStatus,
            'title' => $this->title,
            'actor_id' => $this->actorId,
            'actor_name' => $this->actorName,
        ];
    }
}
