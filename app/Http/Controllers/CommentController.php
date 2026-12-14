<?php

namespace App\Http\Controllers;

use App\Events\TicketCommentDeleted;
use App\Events\TicketCommentSent;
use App\Models\Bug;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function indexBug(Request $request, Bug $bug): JsonResponse
    {
        return $this->listComments($request, $bug);
    }

    public function storeBug(Request $request, Bug $bug): JsonResponse
    {
        return $this->storeComment($request, $bug);
    }

    public function indexTask(Request $request, Task $task): JsonResponse
    {
        return $this->listComments($request, $task);
    }

    public function storeTask(Request $request, Task $task): JsonResponse
    {
        return $this->storeComment($request, $task);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && $comment->user_id !== $user->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk menghapus komentar ini.',
            ], 403);
        }

        $commentId = (int) $comment->id;
        $commentableType = class_basename((string) $comment->commentable_type);
        $commentableId = (int) $comment->commentable_id;

        $comment->delete();

        if (in_array($commentableType, ['Task', 'Bug'], true) && $commentableId > 0) {
            event(new TicketCommentDeleted($commentableType, $commentableId, $commentId));
        }

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus.',
        ]);
    }

    private function listComments(Request $request, Bug|Task $commentable): JsonResponse
    {
        $currentUser = $request->user();
        $comments = $commentable->comments()
            ->with('user:id,name,role,role_title,avatar,avatar_bg,foto_profil')
            ->reorder('id', 'asc')
            ->get()
            ->map(fn (Comment $comment) => $this->formatComment($comment, $currentUser))
            ->values();

        return response()->json([
            'success' => true,
            'comments' => $comments,
        ]);
    }

    private function storeComment(Request $request, Bug|Task $commentable): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'body.required' => 'Komentar tidak boleh kosong.',
            'body.max' => 'Komentar maksimal 2000 karakter.',
        ]);

        $body = trim($validated['body']);
        if ($body === '') {
            return response()->json([
                'success' => false,
                'message' => 'Komentar tidak boleh kosong.',
                'errors' => ['body' => ['Komentar tidak boleh kosong.']],
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();

        $comment = $commentable->comments()->create([
            'user_id' => $user->id,
            'body' => $body,
        ]);

        $comment->load('user:id,name,role,role_title,avatar,avatar_bg,foto_profil');
        $formatted = $this->formatComment($comment, $user);

        $commentableType = $commentable instanceof Task ? 'Task' : 'Bug';
        event(new TicketCommentSent($commentableType, (int) $commentable->id, $formatted));

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil ditambahkan.',
            'comment' => $formatted,
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatComment(Comment $comment, ?User $currentUser): array
    {
        $author = $comment->user;

        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'user_id' => $comment->user_id,
            'user_name' => $author?->name ?? 'Pengguna',
            'user_role' => $author?->role ?? 'developer',
            'user_role_label' => $author?->isAdmin()
                ? 'Admin'
                : ($author?->role_title ?: 'Developer'),
            'user_avatar' => $author?->avatar ?? strtoupper(substr($author?->name ?? 'U', 0, 2)),
            'user_avatar_bg' => $author?->avatar_bg ?? '#475569',
            'user_foto_profil' => $author?->foto_profil_url ?? null,
            'created_at_human' => $comment->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '',
            'created_at_iso' => $comment->created_at?->toIso8601String(),
            'is_mine' => $currentUser !== null && (int) $currentUser->id === (int) $comment->user_id,
            'can_delete' => $currentUser !== null && ($currentUser->isAdmin() || $currentUser->id === $comment->user_id),
        ];
    }
}
