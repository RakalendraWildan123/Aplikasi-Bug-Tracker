<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Task;
use App\Models\TicketMember;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketTeamController extends Controller
{
    public function indexBug(Request $request, Bug $bug): JsonResponse
    {
        return $this->listForTicket($request, $bug);
    }

    public function inviteBug(Request $request, Bug $bug): JsonResponse
    {
        return $this->inviteForTicket($request, $bug);
    }

    public function indexTask(Request $request, Task $task): JsonResponse
    {
        return $this->listForTicket($request, $task);
    }

    public function inviteTask(Request $request, Task $task): JsonResponse
    {
        return $this->inviteForTicket($request, $task);
    }

    public function respond(Request $request, TicketMember $member): JsonResponse
    {
        $user = $request->user();
        if (! $user || (int) $member->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Hanya developer yang diundang yang dapat merespons undangan ini.',
            ], 403);
        }

        if ($member->status !== TicketMember::STATUS_PENDING) {
            return response()->json([
                'message' => 'Undangan ini sudah direspons sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:accept,decline'],
        ]);

        $newStatus = $validated['decision'] === 'accept'
            ? TicketMember::STATUS_ACCEPTED
            : TicketMember::STATUS_DECLINED;

        $member->update([
            'status' => $newStatus,
            'responded_at' => now(),
        ]);

        $member->load(['user:id,name,email,role', 'inviter:id,name']);

        return response()->json([
            'message' => $newStatus === TicketMember::STATUS_ACCEPTED
                ? 'Anda telah bergabung ke dalam tim tiket ini.'
                : 'Anda menolak undangan tim untuk tiket ini.',
            'member' => $this->formatMember($member),
        ]);
    }

    public function destroy(Request $request, TicketMember $member): JsonResponse
    {
        $user = $request->user();
        $ticket = $member->memberable;

        if (! $user || ! ($ticket instanceof Bug || $ticket instanceof Task)) {
            return response()->json(['message' => 'Tiket tidak ditemukan.'], 404);
        }

        if (! $this->canRemoveMember($user, $ticket, $member)) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menghapus anggota tim ini.',
            ], 403);
        }

        $member->delete();

        return response()->json([
            'message' => 'Anggota tim berhasil dihapus.',
        ]);
    }

    private function listForTicket(Request $request, Bug|Task $ticket): JsonResponse
    {
        $user = $request->user();
        $members = $ticket->teamMembers()
            ->with(['user:id,name,email,role', 'inviter:id,name'])
            ->orderByRaw("CASE status WHEN 'accepted' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get()
            ->map(fn (TicketMember $member) => $this->formatMember($member))
            ->values();

        return response()->json([
            'members' => $members,
            'assigned_to' => $ticket->assigned_to,
            'can_manage' => $user ? $this->canManageTeam($user, $ticket) : false,
            'is_admin' => $user ? $user->isAdmin() : false,
        ]);
    }

    private function inviteForTicket(Request $request, Bug|Task $ticket): JsonResponse
    {
        $actor = $request->user();
        if (! $actor || ! $this->canManageTeam($actor, $ticket)) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menambahkan atau mengundang anggota tim pada tiket ini.',
            ], 403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $targetUserId = (int) $validated['user_id'];
        $targetUser = User::query()->active()->find($targetUserId);
        if (! $targetUser) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        if ($ticket->assigned_to && (int) $ticket->assigned_to === $targetUserId) {
            return response()->json([
                'message' => 'Pengguna ini sudah menjadi PIC utama tiket.',
            ], 422);
        }

        if (! $actor->isAdmin() && $targetUserId === (int) $actor->id) {
            return response()->json([
                'message' => 'Anda tidak perlu mengundang diri sendiri.',
            ], 422);
        }

        $isAdminAction = $actor->isAdmin();

        $existing = $ticket->teamMembers()
            ->where('user_id', $targetUserId)
            ->first();

        if ($existing) {
            if ($existing->status === TicketMember::STATUS_ACCEPTED) {
                return response()->json([
                    'message' => 'Pengguna sudah tergabung dalam tim tiket ini.',
                ], 422);
            }

            if ($existing->status === TicketMember::STATUS_PENDING && ! $isAdminAction) {
                return response()->json([
                    'message' => 'Undangan untuk pengguna ini masih menunggu persetujuan.',
                ], 422);
            }

            $existing->update([
                'invited_by' => $actor->id,
                'status' => $isAdminAction ? TicketMember::STATUS_ACCEPTED : TicketMember::STATUS_PENDING,
                'responded_at' => $isAdminAction ? now() : null,
            ]);
            $member = $existing;
        } else {
            $member = $ticket->teamMembers()->create([
                'user_id' => $targetUserId,
                'invited_by' => $actor->id,
                'status' => $isAdminAction ? TicketMember::STATUS_ACCEPTED : TicketMember::STATUS_PENDING,
                'responded_at' => $isAdminAction ? now() : null,
            ]);
        }

        NotificationService::notifyTeamMemberAddedOrInvited($actor, $targetUserId, $ticket, $isAdminAction);

        $member->load(['user:id,name,email,role', 'inviter:id,name']);

        return response()->json([
            'message' => $isAdminAction
                ? "{$targetUser->name} langsung ditambahkan ke tim."
                : "Undangan tim terkirim ke {$targetUser->name}.",
            'member' => $this->formatMember($member),
        ], 201);
    }

    private function canManageTeam(User $user, Bug|Task $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return (int) $ticket->created_by === (int) $user->id
            || $ticket->isTeamCollaborator($user);
    }

    private function canRemoveMember(User $user, Bug|Task $ticket, TicketMember $member): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return (int) $member->user_id === (int) $user->id
            || (int) $ticket->created_by === (int) $user->id
            || ($ticket->assigned_to && (int) $ticket->assigned_to === (int) $user->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMember(TicketMember $member): array
    {
        return [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'user_name' => $member->user?->name ?? 'Pengguna',
            'user_role' => $member->user?->role,
            'invited_by' => $member->invited_by,
            'inviter_name' => $member->inviter?->name,
            'status' => $member->status,
            'responded_at' => $member->responded_at?->toISOString(),
            'created_at' => $member->created_at?->toISOString(),
        ];
    }
}
