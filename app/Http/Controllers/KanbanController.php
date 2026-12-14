<?php

namespace App\Http\Controllers;

use App\Events\KanbanBoardUpdated;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KanbanController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $projectFilter = $request->query('project_id');
        $developerFilter = $request->query('developer_id') ?? $request->query('assigned_to');
        $typeFilter = $request->query('task_type');

        $query = Task::query()
            ->with(['project', 'module', 'assignee', 'teamMembers.user:id,name,avatar,avatar_bg,foto_profil', 'teamMembers.inviter:id,name'])
            ->withCount('comments')
            ->when($projectFilter, function ($q, $projectId) {
                $q->where('project_id', $projectId);
            })
            ->when($developerFilter, function ($q, $devId) {
                $q->where('assigned_to', $devId);
            })
            ->when($typeFilter, function ($q, $taskType) {
                $q->where('task_type', $taskType);
            })
            ->latest('id');

        $tasks = $query->get();

        // Group tasks by the 4 standard Kanban statuses
        $columns = [
            'todo' => [
                'key' => 'todo',
                'title' => 'To Do',
                'description' => 'Tugas belum dikerjakan',
                'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
                'dot_class' => 'bg-slate-500',
                'header_border' => 'border-slate-300',
                'tasks' => $tasks->where('status', 'todo')->values(),
            ],
            'in_progress' => [
                'key' => 'in_progress',
                'title' => 'In Progress',
                'description' => 'Sedang dikerjakan',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'dot_class' => 'bg-sky-500',
                'header_border' => 'border-sky-400',
                'tasks' => $tasks->where('status', 'in_progress')->values(),
            ],
            'review' => [
                'key' => 'review',
                'title' => 'Review',
                'description' => 'Dalam peninjauan',
                'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot_class' => 'bg-amber-500',
                'header_border' => 'border-amber-400',
                'tasks' => $tasks->where('status', 'review')->values(),
            ],
            'done' => [
                'key' => 'done',
                'title' => 'Done',
                'description' => 'Tugas telah selesai',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot_class' => 'bg-emerald-500',
                'header_border' => 'border-emerald-500',
                'tasks' => $tasks->where('status', 'done')->values(),
            ],
        ];

        $projects = Project::query()->orderBy('name')->get(['id', 'name', 'code', 'color']);
        $developers = User::query()
            ->where('is_active', true)
            ->withCount([
                'assignedTasks as active_tasks_count' => fn ($q) => $q->where('status', '!=', 'done'),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'avatar', 'avatar_bg']);
        $currentUser = $request->user();

        $pendingApprovals = Task::query()
            ->with(['project', 'assignee'])
            ->whereNotNull('pending_handover')
            ->latest('id')
            ->get()
            ->filter(fn (Task $t) => (int) ($t->pending_handover['approver_id'] ?? 0) === (int) $currentUser->id)
            ->values();

        if ($request->wantsJson()) {
            return response()->json([
                'columns' => $columns,
                'total_tasks' => $tasks->count(),
                'pending_approvals' => $pendingApprovals,
            ]);
        }

        return view('kanban.index', [
            'user' => $currentUser,
            'columns' => $columns,
            'projects' => $projects,
            'developers' => $developers,
            'pendingApprovals' => $pendingApprovals,
            'taskTypes' => Task::TYPES,
            'selectedProject' => $projectFilter,
            'selectedDeveloper' => $developerFilter,
            'selectedType' => $typeFilter,
        ]);
    }

    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && ! $task->isTeamCollaborator($user)) {
            $errorMessage = 'Hanya Admin atau PIC tugas yang dapat mengubah detail tugas ini.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 403);
            }

            return redirect()->route('kanban.index')->with('error_message', $errorMessage);
        }

        if ($request->input('task_type') === 'bug') {
            $request->merge(['task_type' => 'maintenance']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'task_type' => ['required', 'string', Rule::in(Task::TYPES)],
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
            'target_date' => ['nullable', 'date'],
            'blocker_notes' => ['nullable', 'string', 'max:500'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'task_type.required' => 'Tipe tugas wajib dipilih.',
            'status.required' => 'Status tugas wajib dipilih.',
        ]);

        if (! $user->isAdmin()) {
            unset($validated['assigned_to']);
        }

        $newStatus = $validated['status'];
        if ($newStatus === 'done' && ! $task->completed_at) {
            $validated['completed_at'] = now();
        } elseif ($newStatus !== 'done') {
            $validated['completed_at'] = null;
        }

        $oldAssignedTo = $task->assigned_to ? (int) $task->assigned_to : null;
        $oldStatus = (string) $task->status;

        $task->update($validated);

        if ($task->assigned_to && (int) $task->assigned_to !== $oldAssignedTo) {
            \App\Services\NotificationService::notifyPicAssigned($request->user(), (int) $task->assigned_to, $task);
        }
        if ($task->status !== $oldStatus) {
            \App\Services\NotificationService::notifyTaskStatusChanged($request->user(), $task, $oldStatus, (string) $task->status);
        }

        self::broadcastBoardUpdate('updated', $task, $oldStatus, $request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data tugas berhasil diperbarui.',
                'task' => $task->fresh(['project', 'module', 'assignee']),
            ]);
        }

        return redirect()->route('kanban.index')->with('status_message', 'Data tugas berhasil diperbarui.');
    }

    public function reassign(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin yang dapat mengganti penanggung jawab.',
            ], 403);
        }

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $oldAssignedTo = $task->assigned_to ? (int) $task->assigned_to : null;
        $newAssignedTo = ! empty($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;

        $task->update(['assigned_to' => $newAssignedTo]);

        if ($newAssignedTo && $newAssignedTo !== $oldAssignedTo) {
            \App\Services\NotificationService::notifyPicAssigned($user, $newAssignedTo, $task);
        }

        self::broadcastBoardUpdate('reassigned', $task, (string) $task->status, $user);

        return response()->json([
            'success' => true,
            'message' => 'Penanggung jawab berhasil diperbarui.',
            'task' => $task->fresh(['project', 'module', 'assignee']),
        ]);
    }

    public function updateStatus(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Validasi otoritas: pemilik tugas, anggota tim diterima, atau Admin dapat memindahkan status kartu
        if (! $user->isAdmin() && ! $task->isTeamCollaborator($user)) {
            $assigneeName = $task->assignee?->name ?? 'pengembang lain';
            $errorMessage = $task->assigned_to
                ? "Hanya orang yang mengerjakan task ini ({$assigneeName}) yang dapat memindahkan kartu tugas."
                : 'Tugas ini belum ditugaskan. Ambil alih tugas terlebih dahulu untuk dapat memindahkannya.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 403);
            }

            return redirect()->route('kanban.index')->with('error_message', $errorMessage);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
        ]);

        if (! $user->isAdmin()) {
            unset($validated['assigned_to']);
        }

        $newStatus = $validated['status'];

        $updateData = ['status' => $newStatus];
        if ($newStatus === 'done' && ! $task->completed_at) {
            $updateData['completed_at'] = now();
        } elseif ($newStatus !== 'done') {
            $updateData['completed_at'] = null;
        }

        $oldStatus = (string) $task->status;
        $task->update($updateData);

        if ($newStatus !== $oldStatus) {
            \App\Services\NotificationService::notifyTaskStatusChanged($user, $task, $oldStatus, $newStatus);
            self::broadcastBoardUpdate('status_changed', $task, $oldStatus, $user);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status tugas berhasil diperbarui.',
                'task' => $task->fresh(['project', 'module', 'assignee']),
            ]);
        }

        return redirect()->route('kanban.index')->with('status_message', 'Status tugas berhasil diperbarui.');
    }

    public static function broadcastBoardUpdate(string $action, Task $task, ?string $oldStatus, User $actor): void
    {
        try {
            event(new KanbanBoardUpdated(
                action: $action,
                taskId: (int) $task->id,
                status: (string) $task->status,
                oldStatus: $oldStatus,
                title: (string) $task->title,
                actorId: (int) $actor->id,
                actorName: (string) $actor->name,
            ));
        } catch (\Throwable) {
            // Abaikan jika server Reverb sedang offline
        }
    }
}
