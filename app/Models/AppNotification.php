<?php

namespace App\Models;

use App\Events\AppNotificationCreated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    public const TYPE_PIC_ASSIGNED = 'pic_assigned';
    public const TYPE_HANDOVER_REQUESTED = 'handover_requested';
    public const TYPE_STATUS_CHANGED = 'status_changed';
    public const TYPE_PASSWORD_RESET_REQUESTED = 'password_reset_requested';
    public const TYPE_TEAM_ADDED = 'team_added';
    public const TYPE_TEAM_INVITED = 'team_invited';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'url',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    protected static function booted(): void
    {
        static::created(function (AppNotification $notification): void {
            try {
                event(new AppNotificationCreated($notification));
            } catch (\Throwable) {
                // Abaikan jika server Reverb sedang offline agar tidak mengganggu request utama
            }
        });
    }
}
