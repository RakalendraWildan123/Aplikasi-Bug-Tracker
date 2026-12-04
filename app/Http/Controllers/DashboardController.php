<?php

namespace App\Http\Controllers;

use App\Models\ActionItem;
use App\Models\Bug;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use App\Models\User;
use App\Services\TechnicalPerformanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Tampilkan ringkasan metrik dan aktivitas terpadu pada Dashboard UI.
     */
    public function index(Request $request, TechnicalPerformanceService $techMetricsService): View|JsonResponse
    {
        $user = $request->user();

        // 1. Ringkasan Metrik Cepat (5 query agregat terpadu, menggantikan 24 query COUNT terpisah)
        $projectAgg = Project::selectRaw("
            COUNT(*) as total_projects,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_projects
        ")->first();

        $taskAgg = Task::selectRaw("
            COUNT(*) as total_tasks,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as tasks_in_progress,
            SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) as tasks_todo,
            SUM(CASE WHEN status = 'review' THEN 1 ELSE 0 END) as tasks_review,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as tasks_done,
            SUM(CASE WHEN status != 'done' AND blocker_notes IS NOT NULL AND blocker_notes != '' THEN 1 ELSE 0 END) as blocker_tasks
        ")->first();

        $bugAgg = Bug::selectRaw("
            COUNT(*) as total_bugs,
            SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as open_bugs,
            SUM(CASE WHEN status IN ('open', 'in_progress') AND severity = 'critical' THEN 1 ELSE 0 END) as critical_bugs,
            SUM(CASE WHEN status IN ('open', 'in_progress') AND severity = 'high' THEN 1 ELSE 0 END) as high_bugs,
            SUM(CASE WHEN status IN ('open', 'in_progress') AND severity = 'medium' THEN 1 ELSE 0 END) as medium_bugs,
            SUM(CASE WHEN status IN ('open', 'in_progress') AND severity = 'low' THEN 1 ELSE 0 END) as low_bugs,
            SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as bugs_critical_total,
            SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as bugs_high_total,
            SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as bugs_medium_total,
            SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as bugs_low_total
        ")->first();

        $userAgg = User::selectRaw("
            COUNT(*) as total_accounts_count,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_accounts_count,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_accounts_count,
            SUM(CASE WHEN role = 'developer' AND is_active = 1 THEN 1 ELSE 0 END) as active_developers_count,
            SUM(CASE WHEN role = 'admin' AND is_active = 1 THEN 1 ELSE 0 END) as active_admins_count
        ")->first();

        $metrics = [
            'active_projects' => (int) ($projectAgg->active_projects ?? 0),
            'total_projects' => (int) ($projectAgg->total_projects ?? 0),
            'tasks_in_progress' => (int) ($taskAgg->tasks_in_progress ?? 0),
            'tasks_todo' => (int) ($taskAgg->tasks_todo ?? 0),
            'tasks_review' => (int) ($taskAgg->tasks_review ?? 0),
            'tasks_done' => (int) ($taskAgg->tasks_done ?? 0),
            'total_tasks' => (int) ($taskAgg->total_tasks ?? 0),
            'open_bugs' => (int) ($bugAgg->open_bugs ?? 0),
            'critical_bugs' => (int) ($bugAgg->critical_bugs ?? 0),
            'high_bugs' => (int) ($bugAgg->high_bugs ?? 0),
            'medium_bugs' => (int) ($bugAgg->medium_bugs ?? 0),
            'low_bugs' => (int) ($bugAgg->low_bugs ?? 0),
            'total_bugs' => (int) ($bugAgg->total_bugs ?? 0),
            'bugs_critical_total' => (int) ($bugAgg->bugs_critical_total ?? 0),
            'bugs_high_total' => (int) ($bugAgg->bugs_high_total ?? 0),
            'bugs_medium_total' => (int) ($bugAgg->bugs_medium_total ?? 0),
            'bugs_low_total' => (int) ($bugAgg->bugs_low_total ?? 0),
            'total_releases' => RepoHistory::count(),
            'blocker_tasks' => (int) ($taskAgg->blocker_tasks ?? 0),
            'active_accounts_count' => (int) ($userAgg->active_accounts_count ?? 0),
            'inactive_accounts_count' => (int) ($userAgg->inactive_accounts_count ?? 0),
            'total_accounts_count' => (int) ($userAgg->total_accounts_count ?? 0),
            'active_developers_count' => (int) ($userAgg->active_developers_count ?? 0),
            'active_admins_count' => (int) ($userAgg->active_admins_count ?? 0),
        ];

        // 2. Rilis Kode Terbaru
        $latestRelease = RepoHistory::with('project')->latest('release_date')->first();

        // 3. Tugas Aktif Terkini (Maksimal 5)
        $recentTasks = Task::with(['project', 'assignee'])
            ->whereIn('status', ['in_progress', 'todo', 'review'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // 4. Tugas Tertahan Kendala (Blockers - hanya tugas yang belum selesai)
        $blockerTasks = Task::with(['project', 'assignee'])
            ->where('status', '!=', 'done')
            ->whereNotNull('blocker_notes')
            ->where('blocker_notes', '!=', '')
            ->latest('updated_at')
            ->limit(3)
            ->get();

        // 5. Bug Kritis & Mendesak (Maksimal 4)
        $urgentBugs = Bug::with(['project', 'module', 'assignee'])
            ->whereIn('status', ['open', 'in_progress'])
            ->orderByRaw("CASE WHEN severity = 'critical' THEN 1 WHEN severity = 'high' THEN 2 WHEN severity = 'medium' THEN 3 ELSE 4 END")
            ->latest('created_at')
            ->limit(4)
            ->get();

        // 6. Ringkasan Riwayat Rilis Terkini (Maksimal 3)
        $recentReleases = RepoHistory::with('project')
            ->latest('release_date')
            ->limit(3)
            ->get();

        // 7. Rencana Tindak Lanjut Evaluasi Aktif (Maksimal 3)
        $activeActionItems = ActionItem::with(['evaluation.project', 'assignee'])
            ->whereIn('status', ['planned', 'converted_to_task'])
            ->latest('id')
            ->limit(3)
            ->get();

        // 8. Seluruh Akun Tim (Aktif & Nonaktif untuk Modal Popup)
        $activeAccounts = User::orderByRaw("CASE WHEN is_active = 1 THEN 1 ELSE 2 END")
            ->orderByRaw("CASE WHEN role = 'admin' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get();
        $allAccounts = $activeAccounts;

        // 9. Tim Pengembang Aktif (Maksimal 5)
        $activeDevelopers = User::where('role', 'developer')
            ->where('is_active', true)
            ->limit(5)
            ->get();

        $technicalMetrics = $techMetricsService->summary();
        $isGlobalScope = $user->isAdmin();

        $myTaskAgg = Task::query()
            ->where('assigned_to', $user->id)
            ->selectRaw("
                COUNT(*) as my_tasks_total,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as my_tasks_in_progress,
                SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) as my_tasks_todo,
                SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as my_tasks_done
            ")
            ->first();

        $myBugAgg = Bug::query()
            ->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            })
            ->selectRaw("
                COUNT(*) as my_total_bugs,
                SUM(CASE WHEN status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as my_open_bugs,
                SUM(CASE WHEN status IN ('open', 'in_progress') AND severity = 'critical' THEN 1 ELSE 0 END) as my_critical_bugs
            ")
            ->first();

        $relatedProjectIds = Task::query()
            ->where('assigned_to', $user->id)
            ->pluck('project_id')
            ->merge(
                Bug::query()
                    ->where(fn ($q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
                    ->pluck('project_id')
            )
            ->filter()
            ->unique()
            ->count();

        $personalMetrics = [
            'related_projects_count' => $relatedProjectIds,
            'my_tasks_total' => (int) ($myTaskAgg->my_tasks_total ?? 0),
            'my_tasks_in_progress' => (int) ($myTaskAgg->my_tasks_in_progress ?? 0),
            'my_tasks_todo' => (int) ($myTaskAgg->my_tasks_todo ?? 0),
            'my_tasks_done' => (int) ($myTaskAgg->my_tasks_done ?? 0),
            'my_total_bugs' => (int) ($myBugAgg->my_total_bugs ?? 0),
            'my_open_bugs' => (int) ($myBugAgg->my_open_bugs ?? 0),
            'my_critical_bugs' => (int) ($myBugAgg->my_critical_bugs ?? 0),
        ];

        // Respon JSON jika diminta secara eksplisit melalui API/AJAX
        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'online',
                'name' => config('app.name', 'Aplikasi Bug Tracker'),
                'scope' => $isGlobalScope ? 'global' : 'personal',
                'metrics' => $metrics,
                'personal_metrics' => $personalMetrics,
                'technical_metrics' => $technicalMetrics,
                'active_accounts' => $activeAccounts,
                'latest_release' => $latestRelease,
                'recent_tasks' => $recentTasks,
                'urgent_bugs' => $urgentBugs,
            ]);
        }

        return view('dashboard.index', compact(
            'user',
            'isGlobalScope',
            'metrics',
            'personalMetrics',
            'technicalMetrics',
            'latestRelease',
            'recentTasks',
            'blockerTasks',
            'urgentBugs',
            'recentReleases',
            'activeActionItems',
            'activeDevelopers',
            'activeAccounts'
        ));
    }
}
