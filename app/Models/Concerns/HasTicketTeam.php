<?php

namespace App\Models\Concerns;

use App\Models\TicketMember;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTicketTeam
{
    /**
     * @return MorphMany<TicketMember, $this>
     */
    public function teamMembers(): MorphMany
    {
        return $this->morphMany(TicketMember::class, 'memberable')->orderBy('id');
    }

    /**
     * @return MorphMany<TicketMember, $this>
     */
    public function acceptedTeamMembers(): MorphMany
    {
        return $this->teamMembers()->where('status', TicketMember::STATUS_ACCEPTED);
    }

    public function isTeamCollaborator(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($this->assigned_to && (int) $this->assigned_to === (int) $user->id) {
            return true;
        }

        return $this->acceptedTeamMembers()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * @param  array<int, int|string>  $userIds
     */
    public function addInitialTeamMembers(?User $actor, array $userIds): void
    {
        if (! $actor || $userIds === []) {
            return;
        }

        $isAdmin = $actor->isAdmin();
        $cleanIds = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->reject(fn (int $id) => $this->assigned_to && $id === (int) $this->assigned_to)
            ->when(! $isAdmin, fn ($c) => $c->reject(fn (int $id) => $id === (int) $actor->id))
            ->unique()
            ->values();

        if ($cleanIds->isEmpty()) {
            return;
        }

        $activeUserIds = User::query()
            ->active()
            ->whereIn('id', $cleanIds->all())
            ->pluck('id');

        $now = now();
        foreach ($activeUserIds as $targetUserId) {
            $this->teamMembers()->create([
                'user_id' => $targetUserId,
                'invited_by' => $actor->id,
                'status' => $isAdmin ? TicketMember::STATUS_ACCEPTED : TicketMember::STATUS_PENDING,
                'responded_at' => $isAdmin ? $now : null,
            ]);

            NotificationService::notifyTeamMemberAddedOrInvited($actor, (int) $targetUserId, $this, $isAdmin);
        }
    }
}
