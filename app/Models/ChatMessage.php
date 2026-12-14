<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'recipient_id',
        'reply_to_id',
        'forwarded_from_id',
        'message',
        'is_forwarded',
        'edited_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_forwarded' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * @return BelongsTo<ChatMessage, $this>
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'reply_to_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function toBroadcastArray(): array
    {
        $sender = $this->sender;
        $reply = $this->replyTo;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'recipient_id' => $this->recipient_id,
            'reply_to_id' => $this->reply_to_id,
            'is_forwarded' => (bool) $this->is_forwarded,
            'is_edited' => $this->edited_at !== null,
            'message' => $this->message,
            'created_at_iso' => $this->created_at?->toIso8601String(),
            'created_at_human' => $this->created_at?->timezone('Asia/Jakarta')->format('H:i') ?? '',
            'date_label' => $this->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '',
            'reply_to' => $reply ? [
                'id' => $reply->id,
                'message' => $reply->message,
                'sender_name' => $reply->sender?->name ?? 'Pengguna',
            ] : null,
            'sender' => $sender ? [
                'id' => $sender->id,
                'name' => $sender->name,
                'role' => $sender->role,
                'role_title' => $sender->role_title,
                'avatar' => $sender->avatar ?? 'DV',
                'avatar_bg' => $sender->avatar_bg ?? '#4F46E5',
                'foto_profil_url' => $sender->foto_profil_url,
            ] : null,
        ];
    }
}
