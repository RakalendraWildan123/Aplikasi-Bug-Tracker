<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WebhookController extends Controller
{
    /**
     * Resolve project from API Key header, Bearer token, or request parameter.
     */
    private function resolveProject(Request $request): ?Project
    {
        $apiKey = $request->header('X-API-Key')
            ?? $request->header('X-Project-Key')
            ?? $request->header('X-Gitlab-Token')
            ?? $request->bearerToken()
            ?? $request->input('api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return null;
        }

        return Project::query()->where('api_key', trim($apiKey))->first();
    }

    /**
     * Terima Git Webhook (GitHub, GitLab, atau custom Git hook).
     * Mencatat commit hash & branch ke Timeline Bug/Task yang disebut di commit message
     * (contoh: [BUG-012], [TASK-005]) serta menggeser statusnya ke Review.
     */
    public function handleGit(Request $request): JsonResponse
    {
        $project = $this->resolveProject($request);
        if (! $project) {
            return response()->json([
                'success' => false,
                'message' => 'API Key proyek tidak valid atau tidak ditemukan.',
            ], 401);
        }

        $ref = (string) ($request->input('ref') ?? $request->input('branch') ?? 'main');
        $releaseTag = Str::startsWith($ref, 'refs/tags/')
            ? Str::after($ref, 'refs/tags/')
            : ($request->filled('release_tags') ? trim((string) $request->input('release_tags')) : null);
        $branch = Str::startsWith($ref, 'refs/tags/')
            ? (string) ($request->input('branch') ?? 'main')
            : Str::after($ref, 'refs/heads/');
        if ($branch === '') {
            $branch = 'main';
        }

        $commits = $request->input('commits');
        if (! is_array($commits) || empty($commits)) {
            if (is_array($request->input('head_commit'))) {
                $commits = [$request->input('head_commit')];
            } elseif ($request->filled('message')) {
                $commits = [[
                    'id' => $request->input('commit_hash') ?? $request->input('sha') ?? $request->input('id') ?? '',
                    'message' => $request->input('message'),
                    'author' => ['name' => $request->input('author') ?? 'Developer'],
                    'timestamp' => $request->input('timestamp') ?? now()->toIso8601String(),
                ]];
            } else {
                $commits = [];
            }
        }

        $updatedBugs = [];
        $updatedTasks = [];
        $recordedReleases = [];

        foreach ($commits as $commit) {
            if (! is_array($commit)) {
                continue;
            }

            $message = (string) ($commit['message'] ?? '');
            if ($message === '') {
                continue;
            }

            $hash = (string) ($commit['id'] ?? $commit['sha'] ?? $commit['commit_hash'] ?? '');
            $author = is_array($commit['author'] ?? null)
                ? (string) ($commit['author']['name'] ?? $commit['author']['username'] ?? 'Developer')
                : (string) ($commit['author'] ?? 'Developer');
            $committedAt = (string) ($commit['timestamp'] ?? now()->toIso8601String());

            $linkedTaskId = null;
            if (preg_match('/\[TASK-0*(\d+)\]/i', $message, $taskMatch)) {
                $matchedTask = Task::query()->where('project_id', $project->id)->find((int) $taskMatch[1]);
                if ($matchedTask) {
                    $linkedTaskId = $matchedTask->id;
                }
            }

            $normalizedHash = Str::lower(trim($hash));
            if (strlen($normalizedHash) >= 7) {
                $normalizedHash = substr($normalizedHash, 0, 40);
                try {
                    $releaseDate = Carbon::parse($committedAt)->toDateString();
                } catch (\Throwable) {
                    $releaseDate = now()->toDateString();
                }

                $release = RepoHistory::query()->firstOrCreate(
                    [
                        'project_id' => $project->id,
                        'commit_hash' => $normalizedHash,
                    ],
                    [
                        'task_id' => $linkedTaskId,
                        'release_date' => $releaseDate,
                        'release_tags' => $releaseTag,
                        'branch_name' => $branch,
                        'summary_changes' => trim($message),
                    ]
                );
                $recordedReleases[] = $release->id;
            }

            if (! preg_match_all('/\[(BUG|TASK)-0*(\d+)\]/i', $message, $matches, PREG_SET_ORDER)) {
                continue;
            }

            $entry = [
                'type' => 'git_commit',
                'commit_hash' => $hash !== '' ? substr($hash, 0, 12) : '-',
                'commit_hash_full' => $hash,
                'branch' => $branch,
                'message' => Str::limit(trim($message), 255),
                'author' => $author,
                'committed_at' => $committedAt,
                'handed_over_at' => now()->toIso8601String(),
            ];

            foreach ($matches as $match) {
                $kind = strtoupper($match[1]);
                $itemId = (int) $match[2];

                if ($kind === 'BUG') {
                    $bug = Bug::query()
                        ->where('project_id', $project->id)
                        ->find($itemId);

                    if ($bug) {
                        $logs = is_array($bug->handover_logs) ? $bug->handover_logs : [];
                        $logs[] = $entry;
                        $bug->handover_logs = $logs;
                        if ($bug->status !== 'resolved') {
                            $bug->status = 'review';
                        }
                        $bug->save();
                        $updatedBugs[$bug->id] = $bug->status;

                        if ($bug->converted_task_id) {
                            $linkedTask = Task::query()->find($bug->converted_task_id);
                            if ($linkedTask) {
                                $this->applyGitCommitToTask($linkedTask, $entry);
                                $updatedTasks[$linkedTask->id] = $linkedTask->status;
                            }
                        }
                    }
                } elseif ($kind === 'TASK') {
                    $task = Task::query()
                        ->where('project_id', $project->id)
                        ->find($itemId);

                    if ($task) {
                        $this->applyGitCommitToTask($task, $entry);
                        $updatedTasks[$task->id] = $task->status;
                    }
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook Git berhasil diproses.',
            'project' => $project->code,
            'branch' => $branch,
            'updated_bugs' => $updatedBugs,
            'updated_tasks' => $updatedTasks,
            'recorded_releases' => $recordedReleases,
        ]);
    }

    /**
     * Error Receiver API: menerima error 500 / exception otomatis dari aplikasi klien
     * dan membuat tiket Bug baru lengkap dengan stack trace.
     */
    public function receiveError(Request $request): JsonResponse
    {
        $project = $this->resolveProject($request);
        if (! $project) {
            return response()->json([
                'success' => false,
                'message' => 'API Key proyek tidak valid atau tidak ditemukan.',
            ], 401);
        }

        $rawTitle = $request->input('title')
            ?? $request->input('message')
            ?? $request->input('error');

        if (! is_string($rawTitle) || trim($rawTitle) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Field title atau message error wajib diisi.',
            ], 422);
        }

        $validated = $request->validate([
            'severity' => ['nullable', 'string', Rule::in(Bug::SEVERITIES)],
            'status_code' => ['nullable', 'integer'],
            'module_id' => ['nullable', 'integer'],
            'url' => ['nullable', 'string', 'max:500'],
            'endpoint' => ['nullable', 'string', 'max:500'],
            'environment' => ['nullable', 'string', 'max:100'],
            'file' => ['nullable', 'string', 'max:500'],
            'line' => ['nullable', 'integer'],
            'reported_by' => ['nullable', 'string', 'max:150'],
        ]);

        $moduleId = null;
        if (! empty($validated['module_id'])) {
            $module = Module::query()
                ->where('project_id', $project->id)
                ->find($validated['module_id']);
            $moduleId = $module?->id;
        }

        $stackTrace = $request->input('stack_trace') ?? $request->input('trace');
        if (is_array($stackTrace)) {
            $stackTrace = json_encode($stackTrace, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        $metaLines = [];
        if (! empty($validated['status_code'])) {
            $metaLines[] = 'HTTP Status: ' . $validated['status_code'];
        }
        if (! empty($validated['environment'])) {
            $metaLines[] = 'Environment: ' . $validated['environment'];
        }
        $targetUrl = $validated['url'] ?? $validated['endpoint'] ?? null;
        if ($targetUrl) {
            $metaLines[] = 'URL/Endpoint: ' . $targetUrl;
        }
        if (! empty($validated['file'])) {
            $fileInfo = $validated['file'] . (! empty($validated['line']) ? ':' . $validated['line'] : '');
            $metaLines[] = 'Lokasi: ' . $fileInfo;
        }

        $descriptionParts = [trim($rawTitle)];
        if (! empty($metaLines)) {
            $descriptionParts[] = implode("\n", $metaLines);
        }
        if (is_string($stackTrace) && trim($stackTrace) !== '') {
            $descriptionParts[] = "Stack Trace:\n" . trim($stackTrace);
        }

        $bug = Bug::query()->create([
            'project_id' => $project->id,
            'module_id' => $moduleId,
            'title' => Str::limit(trim($rawTitle), 255, ''),
            'description' => implode("\n\n", $descriptionParts),
            'reported_by' => $validated['reported_by'] ?? 'Error Receiver API',
            'reported_date' => now()->toDateString(),
            'severity' => $validated['severity'] ?? 'critical',
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tiket bug otomatis berhasil dibuat dari Error Receiver API.',
            'bug_code' => 'BUG-' . str_pad((string) $bug->id, 3, '0', STR_PAD_LEFT),
            'bug' => $bug,
        ], 201);
    }

    private function applyGitCommitToTask(Task $task, array $entry): void
    {
        $logs = is_array($task->handover_logs) ? $task->handover_logs : [];
        $logs[] = $entry;
        $task->handover_logs = $logs;

        if ($task->status !== 'done') {
            $task->status = 'review';
        }

        $task->save();
    }
}
