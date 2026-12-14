<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageSent;
use App\Events\ChatMessageUpdated;
use App\Models\AppNotification;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeWithId = $request->integer('with') ?: null;

        $activeRecipient = null;
        if ($activeWithId && $activeWithId !== (int) $user->id) {
            $activeRecipient = User::query()
                ->where('id', $activeWithId)
                ->where('is_active', true)
                ->first();

            if ($activeRecipient) {
                AppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('type', 'chat_dm')
                    ->where('url', route('chat.index', ['with' => $activeRecipient->id]))
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
            }
        }

        $members = User::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'role_title', 'avatar', 'avatar_bg', 'foto_profil']);

        $messages = $this->queryConversation($user->id, $activeRecipient?->id)
            ->map(fn (ChatMessage $m) => $m->toBroadcastArray())
            ->values();

        return view('chat.index', [
            'user' => $user,
            'members' => $members,
            'activeRecipient' => $activeRecipient,
            'messages' => $messages,
        ]);
    }

    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();
        $recipientId = $request->integer('with') ?: null;
        $afterId = $request->integer('after_id') ?: null;

        if ($recipientId === (int) $user->id) {
            $recipientId = null;
        }

        $messages = $this->queryConversation($user->id, $recipientId, $afterId)
            ->map(fn (ChatMessage $m) => $m->toBroadcastArray())
            ->values();

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
            'reply_to_id' => ['nullable', 'integer', 'exists:chat_messages,id'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        $recipientId = ! empty($validated['recipient_id']) ? (int) $validated['recipient_id'] : null;
        if ($recipientId === (int) $user->id) {
            $recipientId = null;
        }

        $chatMessage = ChatMessage::query()->create([
            'user_id' => $user->id,
            'recipient_id' => $recipientId,
            'reply_to_id' => ! empty($validated['reply_to_id']) ? (int) $validated['reply_to_id'] : null,
            'message' => trim($validated['message']),
        ]);

        $chatMessage->load(['sender', 'replyTo.sender']);

        event(new ChatMessageSent($chatMessage));

        if ($recipientId !== null) {
            $this->notifyDirectRecipient($user, $recipientId, $chatMessage->message);
        }

        return response()->json([
            'success' => true,
            'message' => $chatMessage->toBroadcastArray(),
        ], 201);
    }

    public function update(Request $request, ChatMessage $chatMessage): JsonResponse
    {
        $user = $request->user();
        if ((int) $chatMessage->user_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengedit pesan Anda sendiri.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        $chatMessage->update([
            'message' => trim($validated['message']),
            'edited_at' => now(),
        ]);

        $chatMessage->load(['sender', 'replyTo.sender']);

        event(new ChatMessageUpdated($chatMessage));

        return response()->json([
            'success' => true,
            'message' => $chatMessage->toBroadcastArray(),
        ]);
    }

    public function forward(Request $request, ChatMessage $chatMessage): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $recipientId = ! empty($validated['recipient_id']) ? (int) $validated['recipient_id'] : null;
        if ($recipientId === (int) $user->id) {
            $recipientId = null;
        }

        $forwarded = ChatMessage::query()->create([
            'user_id' => $user->id,
            'recipient_id' => $recipientId,
            'forwarded_from_id' => $chatMessage->id,
            'is_forwarded' => true,
            'message' => $chatMessage->message,
        ]);

        $forwarded->load(['sender', 'replyTo.sender']);

        event(new ChatMessageSent($forwarded));

        if ($recipientId !== null) {
            $this->notifyDirectRecipient($user, $recipientId, $forwarded->message, true);
        }

        return response()->json([
            'success' => true,
            'message' => $forwarded->toBroadcastArray(),
        ], 201);
    }

    public function destroy(Request $request, ChatMessage $chatMessage): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $chatMessage->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus pesan ini.');
        }

        $id = $chatMessage->id;
        $ownerId = $chatMessage->user_id;
        $recipientId = $chatMessage->recipient_id;

        $chatMessage->delete();

        event(new ChatMessageDeleted($id, $ownerId, $recipientId));

        return response()->json([
            'success' => true,
        ]);
    }

    private function queryConversation(int $userId, ?int $recipientId = null, ?int $afterId = null)
    {
        return ChatMessage::query()
            ->with(['sender', 'replyTo.sender'])
            ->when($recipientId === null, function ($q) {
                $q->whereNull('recipient_id');
            }, function ($q) use ($userId, $recipientId) {
                $q->where(function ($sub) use ($userId, $recipientId) {
                    $sub->where(function ($a) use ($userId, $recipientId) {
                        $a->where('user_id', $userId)->where('recipient_id', $recipientId);
                    })->orWhere(function ($b) use ($userId, $recipientId) {
                        $b->where('user_id', $recipientId)->where('recipient_id', $userId);
                    });
                });
            })
            ->when($afterId !== null, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(100)
            ->get();
    }

    private function notifyDirectRecipient(User $sender, int $recipientId, string $messageText, bool $isForwarded = false): void
    {
        $prefix = $isForwarded ? "{$sender->name} meneruskan pesan: " : "{$sender->name}: ";

        AppNotification::query()->create([
            'user_id' => $recipientId,
            'type' => 'chat_dm',
            'title' => "Pesan DM Baru dari {$sender->name}",
            'message' => $prefix . Str::limit($messageText, 90),
            'url' => route('chat.index', ['with' => $sender->id]),
        ]);
    }
}
