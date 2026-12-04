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

class BugController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = $request->query('search');
        $projectFilter = $request->query('project_id');
        $severityFilter = $request->query('severity');
        $statusFilter = $request->query('status');
        $developerFilter = $request->query('assigned_to');

        $baseQuery = Bug::query();

        // Metrik statistik bug (bersih, tegas & ringkas)
        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('status', 'open')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'resolved' => (clone $baseQuery)->where('status', 'resolved')->count(),
            'critical' => (clone $baseQuery)->where('severity', 'critical')->count(),
        ];

        $bugsQuery = Bug::query()
            ->with(['project', 'module', 'creator', 'assignee', 'convertedTask', 'duplicateOf:id,title,status', 'teamMembers.user:id,name,avatar,avatar_bg', 'teamMembers.inviter:id,name'])
            ->withCount('comments')
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('reported_by', 'like', "%{$term}%")
                        ->orWhere('root_cause', 'like', "%{$term}%")
                        ->orWhere('solution_notes', 'like', "%{$term}%");
                });
            })
            ->when($projectFilter, fn ($q, $val) => $q->where('project_id', $val))
            ->when($severityFilter, fn ($q, $val) => $q->where('severity', $val))
            ->when($statusFilter, fn ($q, $val) => $q->where('status', $val))
            ->when($developerFilter, fn ($q, $val) => $q->where('assigned_to', $val))
            ->latest('id');

        $bugs = $bugsQuery->paginate(15)->withQueryString();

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

        if ($request->wantsJson()) {
            return response()->json([
                'metrics' => $metrics,
                'bugs' => $bugs,
            ]);
        }

        return view('bugs.index', [
            'user' => $request->user(),
            'bugs' => $bugs,
            'metrics' => $metrics,
            'projects' => $projects,
            'modules' => $modules,
            'developers' => $developers,
            'bugSeverities' => Bug::SEVERITIES,
            'bugStatuses' => Bug::STATUSES,
            'selectedSearch' => $search,
            'selectedProject' => $projectFilter,
            'selectedSeverity' => $severityFilter,
            'selectedStatus' => $statusFilter,
            'selectedDeveloper' => $developerFilter,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'team_member_ids' => ['nullable', 'array'],
            'team_member_ids.*' => ['integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'reported_by' => ['nullable', 'string', 'max:150'],
            'reported_date' => ['nullable', 'date'],
            'severity' => ['required', 'string', Rule::in(Bug::SEVERITIES)],
            'status' => ['required', 'string', Rule::in(Bug::STATUSES)],
            'root_cause' => ['nullable', 'string'],
            'solution_notes' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'extensions:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'max:5120'],
        ], [
            'title.required' => 'Judul bug wajib diisi.',
            'project_id.required' => 'Proyek wajib dipilih.',
            'severity.required' => 'Tingkat keparahan (severity) wajib dipilih.',
            'status.required' => 'Status bug wajib dipilih.',
            'attachment.file' => 'Lampiran harus berupa file yang valid.',
            'attachment.mimes' => 'Format lampiran harus JPG, PNG, WebP, GIF, PDF, DOC/X, XLS/X, TXT, atau ZIP.',
            'attachment.extensions' => 'Ekstensi file lampiran tidak diizinkan.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $validated['attachment_path'] = $file->store('attachments/bugs', 'public');
            $validated['attachment_name'] = basename($file->getClientOriginalName());
        }
        unset($validated['attachment']);

        $user = $request->user();
        $validated['created_by'] = $user->id;

        if ($user->isAdmin()) {
            if (empty($validated['assigned_to'])) {
                $validated['assigned_to'] = null;
            }
            if (empty($validated['status'])) {
                $validated['status'] = 'open';
            }
        } else {
            if (empty($validated['assigned_to'])) {
                $validated['assigned_to'] = $validated['created_by'];
            }
        }

        if (empty($validated['reported_date'])) {
            $validated['reported_date'] = now()->toDateString();
        }

        if ($validated['status'] === 'resolved') {
            $validated['resolved_at'] = now();
        }

        $teamMemberIds = $validated['team_member_ids'] ?? [];
        unset($validated['team_member_ids']);

        $bug = Bug::create($validated);

        if ($bug->assigned_to) {
            \App\Services\NotificationService::notifyPicAssigned($user, (int) $bug->assigned_to, $bug);
        }

        $bug->addInitialTeamMembers($user, $teamMemberIds);



        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Laporan bug baru berhasil ditambahkan.',
                'bug' => $bug->load(['project', 'module', 'assignee']),
            ], 201);
        }

        return redirect()->route('bugs.index')->with('success_message', 'Laporan bug baru berhasil ditambahkan.');
    }

    public function show(Request $request, Bug $bug): JsonResponse
    {
        $bug->load(['project', 'module', 'creator', 'assignee', 'duplicateOf:id,title,status', 'teamMembers.user:id,name,avatar,avatar_bg', 'teamMembers.inviter:id,name']);

        return response()->json([
            'success' => true,
            'bug' => $bug,
        ]);
    }

    public function update(Request $request, Bug $bug): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['sometimes', 'required', 'exists:projects,id'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'reported_by' => ['nullable', 'string', 'max:150'],
            'reported_date' => ['nullable', 'date'],
            'severity' => ['sometimes', 'required', 'string', Rule::in(Bug::SEVERITIES)],
            'status' => ['sometimes', 'required', 'string', Rule::in(Bug::STATUSES)],
            'root_cause' => ['nullable', 'string'],
            'solution_notes' => ['nullable', 'string'],
            'duplicate_of_bug_id' => ['nullable', 'integer', 'exists:bugs,id', 'required_if:status,duplicate'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'extensions:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'max:5120'],
            'hapus_attachment' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Judul bug wajib diisi.',
            'project_id.required' => 'Proyek wajib dipilih.',
            'severity.required' => 'Tingkat keparahan (severity) wajib dipilih.',
            'status.required' => 'Status bug wajib dipilih.',
            'duplicate_of_bug_id.required_if' => 'Pilih tiket bug asli jika menandai sebagai duplikat.',
            'duplicate_of_bug_id.exists' => 'Tiket bug asli yang dipilih tidak ditemukan.',
            'attachment.file' => 'Lampiran harus berupa file yang valid.',
            'attachment.mimes' => 'Format lampiran harus JPG, PNG, WebP, GIF, PDF, DOC/X, XLS/X, TXT, atau ZIP.',
            'attachment.extensions' => 'Ekstensi file lampiran tidak diizinkan.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $oldAttachment = $bug->attachment_path;
        $shouldDeleteOld = false;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $validated['attachment_path'] = $file->store('attachments/bugs', 'public');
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

        if (isset($validated['status'])) {
            if ($validated['status'] === 'duplicate') {
                $actor = $request->user();
                if ($actor && ! $actor->isAdmin() && $bug->assigned_to && ! $bug->isTeamCollaborator($actor)) {
                    $errMsg = 'Hanya Admin atau PIC bug yang dapat menandai bug ini sebagai duplikat.';
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 403);
                    }

                    return redirect()->back()->with('error_message', $errMsg);
                }
                if ((int) ($validated['duplicate_of_bug_id'] ?? 0) === (int) $bug->id) {
                    if ($request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Bug tidak dapat ditandai sebagai duplikat dari dirinya sendiri.',
                            'errors' => ['duplicate_of_bug_id' => ['Bug tidak dapat ditandai sebagai duplikat dari dirinya sendiri.']],
                        ], 422);
                    }

                    return redirect()->back()->withErrors(['duplicate_of_bug_id' => 'Bug tidak dapat ditandai sebagai duplikat dari dirinya sendiri.'])->withInput();
                }
                $validated['resolved_at'] = null;
            } else {
                $validated['duplicate_of_bug_id'] = null;
                if ($validated['status'] === 'resolved' && ! $bug->resolved_at) {
                    $validated['resolved_at'] = now();
                } elseif ($validated['status'] !== 'resolved') {
                    $validated['resolved_at'] = null;
                }
            }
        }

        $oldAssignedTo = $bug->assigned_to ? (int) $bug->assigned_to : null;

        $bug->update($validated);

        if ($bug->assigned_to && (int) $bug->assigned_to !== $oldAssignedTo) {
            \App\Services\NotificationService::notifyPicAssigned($request->user(), (int) $bug->assigned_to, $bug);
        }

        if ($shouldDeleteOld && $oldAttachment) {
            Storage::disk('public')->delete($oldAttachment);
        }



        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data bug berhasil diperbarui.',
                'bug' => $bug->fresh(['project', 'module', 'assignee']),
            ]);
        }

        return redirect()->route('bugs.index')->with('success_message', 'Data bug berhasil diperbarui.');
    }

    public function destroy(Request $request, Bug $bug): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $bug->created_by !== (int) $user->id) {
            $errMsg = 'Hanya Admin atau pelapor awal yang dapat menghapus laporan bug ini.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 403);
            }

            return redirect()->route('bugs.index')->with('error_message', $errMsg);
        }

        $oldAttachment = $bug->attachment_path;
        $bug->delete();

        if ($oldAttachment) {
            Storage::disk('public')->delete($oldAttachment);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Laporan bug berhasil dihapus.',
            ]);
        }

        return redirect()->route('bugs.index')->with('success_message', 'Laporan bug berhasil dihapus.');
    }

    public function takeover(Request $request, Bug $bug): JsonResponse|RedirectResponse
    {
        $currentUser = $request->user();

        if ($bug->status === 'resolved') {
            $errMsg = 'Bug yang sudah diselesaikan (Resolved) tidak dapat diambil alih.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 422)
                : redirect()->back()->with('error_message', $errMsg);
        }

        if ((int) $bug->assigned_to === (int) $currentUser->id) {
            $errMsg = 'Bug ini sudah menjadi tanggung jawab Anda.';
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $errMsg], 422)
                : redirect()->back()->with('error_message', $errMsg);
        }

        $previousAssignee = $bug->assignee;
        $note = $request->input('note', 'Diambil alih oleh ' . $currentUser->name);

        $logs = $bug->handover_logs ?? [];
        $logs[] = [
            'from_developer_id' => $previousAssignee?->id,
            'from_developer_name' => $previousAssignee?->name ?? 'Belum Ditugaskan',
            'to_developer_id' => $currentUser->id,
            'to_developer_name' => $currentUser->name,
            'project_name' => $bug->project?->name,
            'project_code' => $bug->project?->code,
            'note' => $note,
            'handed_over_at' => now()->toIso8601String(),
        ];

        $bug->update([
            'assigned_to' => $currentUser->id,
            'handover_logs' => $logs,
        ]);



        $freshBug = $bug->fresh(['project', 'module', 'assignee']);

        $message = "Bug '{$freshBug->title}' berhasil Anda ambil alih dari " . ($previousAssignee?->name ?? 'developer sebelumnya') . '.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'bug' => $freshBug,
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

    /**
     * Konversi 1-Klik laporan Bug menjadi Task baru di Daftar Tugas / Kanban.
     */
    public function convertToTask(Request $request, Bug $bug): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            $message = 'Hanya Admin (Triage) yang dapat mengonversi bug menjadi tugas tim.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->back()->with('error_message', $message);
        }

        if ($bug->converted_task_id && $bug->convertedTask) {
            $message = 'Bug ini sudah dikonversi menjadi tugas sebelumnya.';
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()->back()->with('error_message', $message);
        }

        $user = $request->user();
        $title = '[Bug Fix] ' . $bug->title;
        if (mb_strlen($title) > 250) {
            $title = mb_substr($title, 0, 247) . '...';
        }

        $assignedTo = $bug->assigned_to;
        if ($assignedTo === null && $user && ! $user->isAdmin()) {
            $assignedTo = $user->id;
        }

        $descParts = [
            "Tindak lanjut perbaikan bug (#{$bug->id} - Keparahan: " . strtoupper($bug->severity) . ').',
            'Deskripsi Bug: ' . ($bug->description ?: '-'),
        ];
        if (! empty($bug->root_cause)) {
            $descParts[] = 'Root Cause: ' . $bug->root_cause;
        }

        $task = Task::query()->create([
            'project_id' => $bug->project_id,
            'module_id' => $bug->module_id,
            'created_by' => $user?->id,
            'assigned_to' => $assignedTo,
            'title' => $title,
            'description' => implode("\n\n", $descParts),
            'task_type' => 'maintenance',
            'status' => 'todo',
            'start_date' => now()->toDateString(),
            'target_date' => now()->addDays(3)->toDateString(),
        ]);

        $bug->update([
            'converted_task_id' => $task->id,
        ]);

        $message = "Bug '{$bug->title}' berhasil dikonversi menjadi tugas '{$task->title}'.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'task' => $task->fresh(['project', 'module', 'assignee']),
                'bug' => $bug->fresh(['project', 'module', 'assignee', 'convertedTask']),
            ], 201);
        }

        return redirect()->route('bugs.index')->with('success_message', $message);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        if ($request->boolean('all')) {
            $bugs = Bug::query()
                ->where('status', '!=', 'duplicate')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'title', 'status'])
                ->map(fn (Bug $b) => [
                    'id' => $b->id,
                    'code' => 'BUG-' . str_pad((string) $b->id, 3, '0', STR_PAD_LEFT),
                    'title' => $b->title,
                    'status' => $b->status,
                ]);

            return response()->json(['matches' => $bugs]);
        }

        $title = trim($request->string('title')->toString());
        $projectId = $request->integer('project_id');

        if (mb_strlen($title) < 3) {
            return response()->json(['matches' => []]);
        }

        $stopWords = ['yang', 'dan', 'saat', 'pada', 'untuk', 'dari', 'atau', 'dengan', 'the', 'and', 'for', 'with', 'error'];
        $words = collect(preg_split('/\s+/', mb_strtolower($title)) ?: [])
            ->map(fn ($w) => trim($w, ".,:;!?\"'()[]{}"))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stopWords, true))
            ->unique()
            ->take(5)
            ->values();

        if ($words->isEmpty()) {
            $words = collect([mb_strtolower($title)]);
        }

        $query = Bug::query()
            ->with('project:id,name,code')
            ->where('status', '!=', 'resolved')
            ->where(function ($q) use ($words, $title) {
                $q->where('title', 'like', "%{$title}%");
                foreach ($words as $word) {
                    $q->orWhere('title', 'like', "%{$word}%");
                }
            });

        if ($projectId > 0) {
            $query->orderByRaw('CASE WHEN project_id = ? THEN 0 ELSE 1 END', [$projectId]);
        }

        $matches = $query->latest('id')
            ->limit(3)
            ->get(['id', 'project_id', 'title', 'status', 'severity'])
            ->map(fn (Bug $b) => [
                'id' => $b->id,
                'code' => 'BUG-' . str_pad((string) $b->id, 3, '0', STR_PAD_LEFT),
                'title' => $b->title,
                'status' => $b->status,
                'severity' => $b->severity,
                'project' => $b->project?->name,
            ]);

        return response()->json([
            'matches' => $matches,
        ]);
    }
}
