<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppComplaint extends Model
{
    public const CATEGORIES = [
        'bug_aplikasi',
        'performa',
        'tampilan_ui',
        'fitur_kurang',
        'lainnya',
    ];

    public const PRIORITIES = [
        'low',
        'medium',
        'high',
        'critical',
    ];

    public const STATUSES = [
        'open',
        'in_review',
        'resolved',
        'closed',
    ];

    protected $fillable = [
        'user_id',
        'category',
        'feature_area',
        'title',
        'description',
        'priority',
        'status',
        'admin_response',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }
}
