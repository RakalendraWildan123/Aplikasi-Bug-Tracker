<?php

namespace App\Models;

use App\Models\Concerns\HasTicketTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class Bug extends Model
{
    /** @use HasFactory<\Database\Factories\BugFactory> */
    use HasFactory, HasTicketTeam;

    public const SEVERITIES = [
        'critical',
        'high',
        'medium',
        'low',
    ];

    public const STATUSES = [
        'open',
        'in_progress',
        'review',
        'resolved',
        'duplicate',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'module_id',
        'created_by',
        'assigned_to',
        'title',
        'description',
        'reported_by',
        'reported_date',
        'severity',
        'status',
        'root_cause',
        'solution_notes',
        'attachment_path',
        'attachment_name',
        'resolved_at',
        'handover_logs',
        'converted_task_id',
        'duplicate_of_bug_id',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'attachment_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reported_date' => 'date',
            'resolved_at' => 'datetime',
            'handover_logs' => 'array',
        ];
    }



    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function convertedTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'converted_task_id');
    }

    /**
     * @return BelongsTo<Bug, $this>
     */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Bug::class, 'duplicate_of_bug_id');
    }

    /**
     * @return HasMany<Bug, $this>
     */
    public function duplicates(): HasMany
    {
        return $this->hasMany(Bug::class, 'duplicate_of_bug_id');
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? Storage::disk('public')->url($this->attachment_path) : null;
    }

    /**
     * @return BelongsTo<Developer, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'created_by');
    }

    /**
     * @return BelongsTo<Developer, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'assigned_to');
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest('id');
    }



    /**
     * Scope a query to filter bugs by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException("Invalid bug status: {$status}");
        }

        return $query->where('status', $status);
    }

    /**
     * Scope a query to filter bugs by severity.
     */
    public function scopeSeverity(Builder $query, string $severity): Builder
    {
        if (! in_array($severity, self::SEVERITIES, true)) {
            throw new InvalidArgumentException("Invalid bug severity: {$severity}");
        }

        return $query->where('severity', $severity);
    }

    /**
     * Scope a query to only include open bugs.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope a query to filter bugs for a specific project.
     */
    public function scopeForProject(Builder $query, int $projectId): Builder
    {
        return $query->where('project_id', $projectId);
    }

    /**
     * Scope a query to filter bugs assigned to a specific developer.
     */
    public function scopeAssignedTo(Builder $query, int $developerId): Builder
    {
        return $query->where('assigned_to', $developerId);
    }
}
