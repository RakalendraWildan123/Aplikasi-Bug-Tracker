<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = $request->query('search');
        $projectFilter = $request->query('project_id');
        $statusFilter = $request->query('status');
        $typeFilter = $request->query('task_type');
        $developerFilter = $request->query('assigned_to');
        $activeTab = $request->query('tab', 'all');
        $currentUser = $request->user();

        $baseQuery = Task::query();

        // 1. Metrik Statistik Tugas
        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'todo' => (clone $baseQuery)->where('status', 'todo')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'review' => (clone $baseQuery)->where('status', 'review')->count(),
            'done' => (clone $baseQuery)->where('status', 'done')->count(),
        ];

        // 2. Hitung Jumlah untuk Tab Navigasi: Semua Task vs Task Saya
        $allTasksCount = (clone $baseQuery)->count();
        $myTasksCount = (clone $baseQuery)
            ->where(function ($sub) use ($currentUser) {
                $sub->where('assigned_to', $currentUser->id)
                    ->orWhereHas('acceptedTeamMembers', fn ($tm) => $tm->where('user_id', $currentUser->id));
            })
            ->count();

        // 3. Query Koleksi Tasks (Pencatatan bug tidak otomatis menambahkan task baru)
        $tasksQuery = Task::query()
            ->with(['project', 'module', 'creator', 'assignee', 'repoHistories', 'teamMembers.user:id,name,avatar,avatar_bg,foto_profil', 'teamMembers.inviter:id,name'])
            ->withCount('comments')
            ->when($activeTab === 'my_tasks', function ($q) use ($currentUser) {
                $q->where(function ($sub) use ($currentUser) {
                    $sub->where('assigned_to', $currentUser->id)
                        ->orWhereHas('acceptedTeamMembers', fn ($tm) => $tm->where('user_id', $currentUser->id));
                });
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('blocker_notes', 'like', "%{$term}%");
                });
            })
            ->when($projectFilter, fn ($q, $val) => $q->where('project_id', $val))
            ->when($statusFilter, fn ($q, $val) => $q->where('status', $val))
            ->when($typeFilter, fn ($q, $val) => $q->where('task_type', $val))
            ->when($developerFilter, fn ($q, $val) => $q->where('assigned_to', $val))
            ->latest('id');

        $tasks = $tasksQuery->paginate(15)->withQueryString();

        $projects = Project::query()->orderBy('name')->get(['id', 'name', 'code', 'color']);
        $modules = Module::query()->orderBy('name')->get(['id', 'name', 'project_id']);
        $developers = User::query()
            ->where('is_active', true)
            ->withCount([
                'assignedTasks as active_tasks_count' => fn ($q) => $q->where('status', '!=', 'done'),
                'assignedBugs as active_bugs_count' => fn ($q) => $q->whereNotIn('status', ['resolved', 'duplicate']),
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'avatar', 'avatar_bg']);
        $availableBugs = Bug::query()
            ->with(['project:id,code,name'])
            ->whereNull('converted_task_id')
            ->orderByDesc('id')
            ->get(['id', 'project_id', 'module_id', 'title', 'description', 'root_cause', 'severity']);

        $pendingApprovals = Task::query()
            ->with(['project', 'assignee'])
            ->whereNotNull('pending_handover')
            ->latest('id')
            ->get()
            ->filter(fn (Task $t) => (int) ($t->pending_handover['approver_id'] ?? 0) === (int) $currentUser->id)
            ->values();

        if ($request->wantsJson()) {
            return response()->json([
                'metrics' => $metrics,
                'tasks' => $tasks,
                'active_tab' => $activeTab,
                'all_tasks_count' => $allTasksCount,
                'my_tasks_count' => $myTasksCount,
                'pending_approvals' => $pendingApprovals,
            ]);
        }

        return view('tasks.index', [
            'user' => $currentUser,
            'tasks' => $tasks,
            'metrics' => $metrics,
            'projects' => $projects,
            'modules' => $modules,
            'developers' => $developers,
            'availableBugs' => $availableBugs,
            'pendingApprovals' => $pendingApprovals,
            'taskTypes' => Task::TYPES,
            'taskStatuses' => Task::STATUSES,
            'selectedSearch' => $search,
            'selectedProject' => $projectFilter,
            'selectedStatus' => $statusFilter,
            'selectedType' => $typeFilter,
            'selectedDeveloper' => $developerFilter,
            'activeTab' => $activeTab,
            'allTasksCount' => $allTasksCount,
            'myTasksCount' => $myTasksCount,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->input('task_type') === 'bug') {
            $request->merge(['task_type' => 'maintenance']);
        }

        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'team_member_ids' => ['nullable', 'array'],
            'team_member_ids.*' => ['integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'task_type' => ['required', 'string', Rule::in(Task::TYPES)],
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'blocker_notes' => ['nullable', 'string'],
            'source_bug_id' => ['nullable', 'exists:bugs,id'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'extensions:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'max:5120'],
            'hapus_attachment' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'title.max' => 'Judul tugas tidak boleh melebihi 255 karakter.',
            'project_id.required' => 'Proyek wajib dipilih.',
            'project_id.exists' => 'Proyek yang dipilih tidak terdaftar.',
            'module_id.exists' => 'Modul yang dipilih tidak terdaftar.',
            'assigned_to.exists' => 'Pengembang yang dipilih tidak terdaftar.',
            'task_type.required' => 'Tipe tugas wajib dipilih.',
            'task_type.in' => 'Tipe tugas yang dipilih tidak valid.',
            'status.required' => 'Status tugas wajib dipilih.',
            'status.in' => 'Status tugas yang dipilih tidak valid.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'target_date.date' => 'Format target deadline tidak valid.',
            'attachment.file' => 'Lampiran harus berupa file yang valid.',
            'attachment.mimes' => 'Format lampiran harus JPG, PNG, WebP, GIF, PDF, DOC/X, XLS/X, TXT, atau ZIP.',
            'attachment.extensions' => 'Ekstensi file lampiran tidak diizinkan.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $validated['attachment_path'] = \App\Support\MediaStorage::store($file, 'attachments/tasks');
            $validated['attachment_name'] = basename($file->getClientOriginalName());
        }
        unset($validated['attachment'], $validated['hapus_attachment']);

        $user = $request->user() ?? Auth::user();
        $validated['created_by'] = $user?->id ?? Auth::id();

        if ($user && $user->isAdmin()) {
            if (empty($validated['assigned_to'])) {
                $validated['assigned_to'] = null;
            }
            if (empty($validated['status'])) {
                $validated['status'] = 'todo';
            }
        } else {
            if (empty($validated['assigned_to'])) {
                $validated['assigned_to'] = $validated['created_by'];
            }
        }

        if ($validated['status'] === 'done') {
            $validated['completed_at'] = now();
        }

        $sourceBugId = $validated['source_bug_id'] ?? null;
        $teamMemberIds = $validated['team_member_ids'] ?? [];
        unset($validated['source_bug_id'], $validated['team_member_ids']);

        $task = Task::create($validated);

        if ($task->assigned_to) {
            \App\Services\NotificationService::notifyPicAssigned($user, (int) $task->assigned_to, $task);
        }

        $task->addInitialTeamMembers($user, $teamMemberIds);

        if (! empty($sourceBugId)) {
            Bug::query()
                ->where('id', $sourceBugId)
                ->whereNull('converted_task_id')
                ->update(['converted_task_id' => $task->id]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tugas baru berhasil ditambahkan.',
                'task' => $task->load(['project', 'module', 'assignee']),
            ], 201);
        }

        return redirect()->route('tasks.index')->with('success_message', 'Tugas baru berhasil ditambahkan.');
    }

    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isAdmin() && ! $task->isTeamCollaborator($currentUser)) {
            $errorMessage = 'Hanya Admin atau PIC tugas yang dapat mengubah detail tugas ini.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 403);
            }

            return redirect()->route('tasks.index')->with('error_message', $errorMessage);
        }

        if ($request->input('task_type') === 'bug') {
            $request->merge(['task_type' => 'maintenance']);
        }

        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'team_member_ids' => ['nullable', 'array'],
            'team_member_ids.*' => ['integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'task_type' => ['required', 'string', Rule::in(Task::TYPES)],
            'status' => ['required', 'string', Rule::in(Task::STATUSES)],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'blocker_notes' => ['nullable', 'string'],
            'source_bug_id' => ['nullable', 'exists:bugs,id'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'extensions:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'max:5120'],
            'hapus_attachment' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'title.max' => 'Judul tugas tidak boleh melebihi 255 karakter.',
            'project_id.required' => 'Proyek wajib dipilih.',
            'project_id.exists' => 'Proyek yang dipilih tidak terdaftar.',
            'module_id.exists' => 'Modul yang dipilih tidak terdaftar.',
            'assigned_to.exists' => 'Pengembang yang dipilih tidak terdaftar.',
            'task_type.required' => 'Tipe tugas wajib dipilih.',
            'task_type.in' => 'Tipe tugas yang dipilih tidak valid.',
            'status.required' => 'Status tugas wajib dipilih.',
            'status.in' => 'Status tugas yang dipilih tidak valid.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'target_date.date' => 'Format target deadline tidak valid.',
            'attachment.file' => 'Lampiran harus berupa file yang valid.',
            'attachment.mimes' => 'Format lampiran harus JPG, PNG, WebP, GIF, PDF, DOC/X, XLS/X, TXT, atau ZIP.',
            'attachment.extensions' => 'Ekstensi file lampiran tidak diizinkan.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $oldAttachment = $task->attachment_path;
        $shouldDeleteOld = false;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $validated['attachment_path'] = \App\Support\MediaStorage::store($file, 'attachments/tasks');
            $validated['attachment_name'] = basename($file->getClientOriginalName());
            $shouldDeleteOld = $oldAttachment !== null && $oldAttachment !== $validated['attachment_path'];
        } elseif ($request->boolean('hapus_attachment')) {
            $validated['attachment_path'] = null;
            $validated['attachment_name'] = null;
            $shouldDeleteOld = $oldAttachment !== null;
        }
        unset($validated['attachment'], $validated['hapus_attachment']);

        if (! $request->has('assigned_to') || (! $request->user()?->isAdmin() && is_null($request->input('assigned_to')))) {
            unset($validated['assigned_to']);
        }

        if ($validated['status'] === 'done' && ! $task->completed_at) {
            $validated['completed_at'] = now();
        } elseif ($validated['status'] !== 'done') {
            $validated['completed_at'] = null;
        }

        $oldAssignedTo = $task->assigned_to ? (int) $task->assigned_to : null;
        $oldStatus = (string) $task->status;

        $teamMemberIds = $validated['team_member_ids'] ?? [];
        unset($validated['team_member_ids']);

        $task->update($validated);

        if ($currentUser->isAdmin() && $request->boolean('sync_team')) {
            $targetIds = collect($teamMemberIds)
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $id > 0)
                ->reject(fn (int $id) => $task->assigned_to && $id === (int) $task->assigned_to)
                ->unique()
                ->values();

            $task->acceptedTeamMembers()
                ->whereNotIn('user_id', $targetIds->all())
                ->delete();

            $existingUserIds = $task->teamMembers()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
            $toAdd = $targetIds->reject(fn (int $id) => in_array($id, $existingUserIds, true))->values()->all();
            $task->addInitialTeamMembers($currentUser, $toAdd);
        }

        if ($task->assigned_to && (int) $task->assigned_to !== $oldAssignedTo) {
            \App\Services\NotificationService::notifyPicAssigned($request->user(), (int) $task->assigned_to, $task);
        }
        if ($task->status !== $oldStatus) {
            \App\Services\NotificationService::notifyTaskStatusChanged($request->user(), $task, $oldStatus, (string) $task->status);
        }

        if ($shouldDeleteOld && $oldAttachment) {
            \App\Support\MediaStorage::delete($oldAttachment);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data tugas berhasil diperbarui.',
                'task' => $task->fresh(['project', 'module', 'assignee']),
            ]);
        }

        return redirect()->route('tasks.index')->with('success_message', 'Data tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        // Validasi hak akses: pemilik tugas atau Admin dapat menghapusnya
        if (! $user->isAdmin() && (int) $task->assigned_to !== (int) $user->id) {
            $assigneeName = $task->assignee?->name ?? 'pengembang lain';
            $errorMessage = $task->assigned_to
                ? "Hanya orang yang mengerjakan task ini ({$assigneeName}) yang dapat menghapusnya."
                : 'Tugas ini belum ditugaskan. Ambil alih tugas terlebih dahulu untuk dapat mengelolanya.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], 403);
            }

            return redirect()->route('tasks.index')->with('error_message', $errorMessage);
        }

        $oldAttachment = $task->attachment_path;
        $task->delete();

        if ($oldAttachment) {
            \App\Support\MediaStorage::delete($oldAttachment);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tugas berhasil dihapus.',
            ]);
        }

        return redirect()->route('tasks.index')->with('success_message', 'Tugas berhasil dihapus.');
    }

    private function handoverError(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? response()->json(['success' => false, 'message' => $message], $status)
            : redirect()->back()->with('error_message', $message);
    }

    public function takeover(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $currentUser = $request->user();

        if ($task->status === 'done') {
            return $this->handoverError($request, 'Tugas yang sudah selesai (Done) tidak dapat diambil alih.');
        }

        if (! empty($task->pending_handover)) {
            return $this->handoverError($request, 'Tugas ini sedang menunggu persetujuan serah terima.');
        }

        if ((int) $task->assigned_to === (int) $currentUser->id) {
            return $this->handoverError($request, 'Tugas ini sudah menjadi tanggung jawab Anda.');
        }

        if ($task->isTeamCollaborator($currentUser)) {
            return $this->handoverError($request, 'Anda sudah tergabung dalam tim pengerjaan tugas ini.');
        }

        $previousAssignee = $task->assignee;
        $note = trim((string) $request->input('note', '')) ?: 'Diambil alih oleh ' . $currentUser->name;

        // Jika tugas belum memiliki penanggung jawab (misal tugas terbuka buatan Admin), langsung diambil tanpa perlu persetujuan
        if ($task->assigned_to === null || ! $previousAssignee) {
            $logs = $task->handover_logs ?? [];
            $logs[] = [
                'from_developer_id' => null,
                'from_developer_name' => 'Belum Ditugaskan',
                'to_developer_id' => $currentUser->id,
                'to_developer_name' => $currentUser->name,
                'project_name' => $task->project?->name,
                'project_code' => $task->project?->code,
                'note' => $note,
                'action' => 'takeover',
                'handed_over_at' => now()->toIso8601String(),
            ];

            $task->update([
                'assigned_to' => $currentUser->id,
                'handover_logs' => $logs,
                'pending_handover' => null,
            ]);

            $freshTask = $task->fresh(['project', 'module', 'assignee']);
            $message = "Tugas '{$freshTask->title}' berhasil Anda ambil.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'pending' => false,
                    'message' => $message,
                    'task' => $freshTask,
                    'user' => [
                        'id' => $currentUser->id,
                        'name' => $currentUser->name,
                        'avatar' => $currentUser->avatar ?? 'AK',
                        'avatar_bg' => $currentUser->avatar_bg ?? '#1E293B',
                        'foto_profil_url' => $currentUser->foto_profil_url,
                    ],
                ]);
            }

            return redirect()->back()->with('success_message', $message);
        }

        // Jika sudah ada pemilik, kirim permintaan persetujuan ke pemilik tugas saat ini
        $pending = [
            'type' => 'takeover',
            'requested_by_id' => $currentUser->id,
            'requested_by_name' => $currentUser->name,
            'from_developer_id' => $previousAssignee->id,
            'from_developer_name' => $previousAssignee->name,
            'to_developer_id' => $currentUser->id,
            'to_developer_name' => $currentUser->name,
            'approver_id' => $previousAssignee->id,
            'approver_name' => $previousAssignee->name,
            'note' => $note,
            'requested_at' => now()->toIso8601String(),
        ];

        $task->update(['pending_handover' => $pending]);

        \App\Services\NotificationService::notifyHandoverRequested($currentUser, (int) $previousAssignee->id, $task, 'takeover');

        $freshTask = $task->fresh(['project', 'module', 'assignee']);
        $message = "Permintaan ambil alih tugas '{$freshTask->title}' telah dikirim ke {$previousAssignee->name} untuk disetujui.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'pending' => true,
                'message' => $message,
                'task' => $freshTask,
            ]);
        }

        return redirect()->back()->with('success_message', $message);
    }

    public function transfer(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $currentUser = $request->user();

        if ($task->status === 'done') {
            return $this->handoverError($request, 'Tugas yang sudah selesai (Done) tidak dapat dialihkan (handover).');
        }

        if (! $currentUser->isAdmin() && (int) $task->assigned_to !== (int) $currentUser->id) {
            return $this->handoverError($request, 'Hanya penanggung jawab tugas atau Admin yang dapat mengalihkan tugas ini.', 403);
        }

        if (! empty($task->pending_handover)) {
            return $this->handoverError($request, 'Tugas ini sedang menunggu persetujuan serah terima.');
        }

        $validated = $request->validate([
            'target_developer_id' => ['required', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'target_developer_id.required' => 'Pilih rekan tim penerima tugas.',
            'target_developer_id.exists' => 'Rekan tim yang dipilih tidak terdaftar.',
            'note.max' => 'Catatan pengalihan maksimal 500 karakter.',
        ]);

        $targetUser = \App\Models\User::findOrFail($validated['target_developer_id']);

        if ((int) $targetUser->id === (int) $currentUser->id) {
            return $this->handoverError($request, 'Anda tidak dapat mengalihkan tugas ke diri sendiri.');
        }

        if ((int) $targetUser->id === (int) $task->assigned_to) {
            return $this->handoverError($request, 'Tugas ini sudah ditugaskan kepada rekan tim tersebut.');
        }

        if (! $targetUser->is_active) {
            return $this->handoverError($request, 'Rekan tim yang dipilih sedang nonaktif dan tidak dapat menerima tugas.');
        }

        $previousAssignee = $task->assignee;
        $note = ! empty($validated['note'])
            ? $validated['note']
            : "Dialihkan oleh {$currentUser->name} kepada {$targetUser->name}";

        // Kirim permintaan persetujuan ke calon penerima tugas
        $pending = [
            'type' => 'transfer',
            'requested_by_id' => $currentUser->id,
            'requested_by_name' => $currentUser->name,
            'from_developer_id' => $previousAssignee?->id ?? $currentUser->id,
            'from_developer_name' => $previousAssignee?->name ?? $currentUser->name,
            'to_developer_id' => $targetUser->id,
            'to_developer_name' => $targetUser->name,
            'approver_id' => $targetUser->id,
            'approver_name' => $targetUser->name,
            'note' => $note,
            'requested_at' => now()->toIso8601String(),
        ];

        $task->update(['pending_handover' => $pending]);

        \App\Services\NotificationService::notifyHandoverRequested($currentUser, (int) $targetUser->id, $task, 'transfer');

        $freshTask = $task->fresh(['project', 'module', 'assignee']);
        $message = "Permintaan pengalihan tugas '{$freshTask->title}' telah dikirim ke {$targetUser->name} untuk disetujui.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'pending' => true,
                'message' => $message,
                'task' => $freshTask,
            ]);
        }

        return redirect()->back()->with('success_message', $message);
    }

    public function approveHandover(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $pending = $task->pending_handover;
        $currentUser = $request->user();

        if (empty($pending)) {
            $errMsg = 'Tidak ada permintaan persetujuan yang aktif pada tugas ini.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 422)
                : redirect()->back()->with('error_message', $errMsg);
        }

        if ((int) ($pending['approver_id'] ?? 0) !== (int) $currentUser->id) {
            return $this->handoverError($request, 'Anda tidak berwenang menyetujui permintaan serah terima tugas ini.', 403);
        }

        if ($task->status === 'done') {
            $task->update(['pending_handover' => null]);
            return $this->handoverError($request, 'Tugas sudah selesai (Done) dan tidak dapat diserahterimakan.');
        }

        $logs = $task->handover_logs ?? [];
        $logs[] = [
            'from_developer_id' => $pending['from_developer_id'] ?? null,
            'from_developer_name' => $pending['from_developer_name'] ?? 'Belum Ditugaskan',
            'to_developer_id' => $pending['to_developer_id'],
            'to_developer_name' => $pending['to_developer_name'],
            'project_name' => $task->project?->name,
            'project_code' => $task->project?->code,
            'note' => $pending['note'] ?? '',
            'action' => $pending['type'] ?? 'takeover',
            'approved_by_id' => $currentUser->id,
            'approved_by_name' => $currentUser->name,
            'approved_at' => now()->toIso8601String(),
            'handed_over_at' => now()->toIso8601String(),
        ];

        $task->update([
            'assigned_to' => $pending['to_developer_id'],
            'handover_logs' => $logs,
            'pending_handover' => null,
        ]);

        $freshTask = $task->fresh(['project', 'module', 'assignee']);
        $message = ($pending['type'] ?? '') === 'transfer'
            ? "Anda menyetujui penerimaan tugas '{$freshTask->title}'."
            : "Anda menyetujui ambil alih tugas '{$freshTask->title}' oleh {$pending['to_developer_name']}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'task' => $freshTask,
            ]);
        }

        return redirect()->back()->with('success_message', $message);
    }

    public function rejectHandover(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $pending = $task->pending_handover;
        $currentUser = $request->user();

        if (empty($pending)) {
            $errMsg = 'Tidak ada permintaan persetujuan yang aktif pada tugas ini.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 422)
                : redirect()->back()->with('error_message', $errMsg);
        }

        if ((int) ($pending['approver_id'] ?? 0) !== (int) $currentUser->id) {
            $errMsg = 'Anda tidak berwenang menolak permintaan serah terima tugas ini.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 403)
                : redirect()->back()->with('error_message', $errMsg);
        }

        $rejectReason = trim((string) $request->input('reason', ''));
        $logs = $task->handover_logs ?? [];
        $logs[] = [
            'from_developer_id' => $pending['from_developer_id'] ?? null,
            'from_developer_name' => $pending['from_developer_name'] ?? 'Belum Ditugaskan',
            'to_developer_id' => $pending['to_developer_id'],
            'to_developer_name' => $pending['to_developer_name'],
            'project_name' => $task->project?->name,
            'project_code' => $task->project?->code,
            'note' => 'Ditolak oleh ' . $currentUser->name . ($rejectReason !== '' ? ": {$rejectReason}" : ''),
            'action' => 'rejected_' . ($pending['type'] ?? 'handover'),
            'rejected_by_id' => $currentUser->id,
            'rejected_by_name' => $currentUser->name,
            'handed_over_at' => now()->toIso8601String(),
        ];

        $task->update([
            'handover_logs' => $logs,
            'pending_handover' => null,
        ]);

        $freshTask = $task->fresh(['project', 'module', 'assignee']);
        $message = "Permintaan serah terima tugas '{$freshTask->title}' telah ditolak.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'task' => $freshTask,
            ]);
        }

        return redirect()->back()->with('success_message', $message);
    }

    public function cancelHandover(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $pending = $task->pending_handover;
        $currentUser = $request->user();

        if (empty($pending)) {
            $errMsg = 'Tidak ada permintaan persetujuan yang aktif pada tugas ini.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 422)
                : redirect()->back()->with('error_message', $errMsg);
        }

        if ((int) ($pending['requested_by_id'] ?? 0) !== (int) $currentUser->id) {
            $errMsg = 'Hanya pengaju permintaan yang dapat membatalkannya.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 403)
                : redirect()->back()->with('error_message', $errMsg);
        }

        $task->update(['pending_handover' => null]);

        $message = "Permintaan serah terima tugas '{$task->title}' telah dibatalkan.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'task' => $task->fresh(['project', 'module', 'assignee']),
            ]);
        }

        return redirect()->back()->with('success_message', $message);
    }
}
