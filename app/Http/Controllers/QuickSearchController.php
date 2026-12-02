<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\RepoHistory;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $results = [];

        // Cek apakah query berbentuk kode tiket (misal BUG-045, TASK-012, atau angka)
        $bugIdMatch = null;
        $taskIdMatch = null;
        if (preg_match('/^BUG-0*(\d+)$/i', $q, $m)) {
            $bugIdMatch = (int) $m[1];
        } elseif (preg_match('/^TASK-0*(\d+)$/i', $q, $m)) {
            $taskIdMatch = (int) $m[1];
        } elseif (ctype_digit($q)) {
            $bugIdMatch = (int) $q;
            $taskIdMatch = (int) $q;
        }

        // 1. Pelacak Bug
        $bugs = Bug::query()
            ->with('project:id,name,code')
            ->where(function ($query) use ($q, $bugIdMatch) {
                if ($bugIdMatch) {
                    $query->where('id', $bugIdMatch)->orWhere('title', 'like', "%{$q}%");
                } else {
                    $query->where('title', 'like', "%{$q}%");
                }
            })
            ->latest('id')
            ->limit(5)
            ->get(['id', 'project_id', 'title', 'status', 'severity']);

        foreach ($bugs as $bug) {
            $code = 'BUG-' . str_pad((string) $bug->id, 3, '0', STR_PAD_LEFT);
            $results[] = [
                'type' => 'Bug',
                'code' => $code,
                'title' => $bug->title,
                'meta' => ($bug->project?->code ?? 'BUG') . ' • ' . strtoupper($bug->status),
                'url' => route('bugs.index', ['search' => $bug->title]),
            ];
        }

        // 2. Daftar Tugas / Kanban
        $tasks = Task::query()
            ->with('project:id,name,code')
            ->where(function ($query) use ($q, $taskIdMatch) {
                if ($taskIdMatch) {
                    $query->where('id', $taskIdMatch)->orWhere('title', 'like', "%{$q}%");
                } else {
                    $query->where('title', 'like', "%{$q}%");
                }
            })
            ->latest('id')
            ->limit(5)
            ->get(['id', 'project_id', 'title', 'status']);

        foreach ($tasks as $task) {
            $code = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);
            $results[] = [
                'type' => 'Task',
                'code' => $code,
                'title' => $task->title,
                'meta' => ($task->project?->code ?? 'TASK') . ' • ' . strtoupper($task->status),
                'url' => route('tasks.index', ['search' => $task->title]),
            ];
        }

        // 3. Riwayat Rilis
        $releases = RepoHistory::query()
            ->with('project:id,name,code')
            ->where(function ($query) use ($q) {
                $query->where('release_tags', 'like', "%{$q}%")
                    ->orWhere('commit_hash', 'like', "%{$q}%")
                    ->orWhere('branch_name', 'like', "%{$q}%")
                    ->orWhere('summary_changes', 'like', "%{$q}%");
            })
            ->latest('release_date')
            ->limit(5)
            ->get(['id', 'project_id', 'release_tags', 'branch_name', 'commit_hash']);

        foreach ($releases as $rel) {
            $tag = $rel->release_tags ?: substr((string) $rel->commit_hash, 0, 8);
            $results[] = [
                'type' => 'Rilis',
                'code' => $tag,
                'title' => "Branch {$rel->branch_name} (" . substr((string) $rel->commit_hash, 0, 7) . ')',
                'meta' => $rel->project?->code ?? 'REL',
                'url' => route('releases.index', ['search' => $tag]),
            ];
        }

        return response()->json([
            'results' => $results,
        ]);
    }
}
