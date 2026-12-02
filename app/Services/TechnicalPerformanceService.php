<?php

namespace App\Services;

use App\Models\Bug;
use App\Models\RepoHistory;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TechnicalPerformanceService
{
    /**
     * Hitung Metrik Performa Teknis:
     * 1. MTTR (Mean Time to Resolution)
     * 2. Bug Density per Modul
     * 3. Re-open Rate / Regression
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        // 1. MTTR (Mean Time to Resolution) dari bug yang sudah resolved
        $resolvedBugs = Bug::query()
            ->where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->get(['id', 'reported_date', 'created_at', 'resolved_at']);

        $totalHours = 0.0;
        $counted = 0;

        foreach ($resolvedBugs as $bug) {
            $start = $bug->reported_date
                ? Carbon::parse($bug->reported_date)->startOfDay()
                : Carbon::parse($bug->created_at);
            $end = Carbon::parse($bug->resolved_at);

            // Jika resolved pada hari yang sama dengan reported_date, gunakan created_at agar lebih akurat
            if ($end->lt($start) && $bug->created_at) {
                $start = Carbon::parse($bug->created_at);
            }

            $hours = max(0.0, $start->diffInMinutes($end) / 60);
            $totalHours += $hours;
            $counted++;
        }

        $mttrHours = $counted > 0 ? round($totalHours / $counted, 1) : 0.0;
        $mttrDays = $counted > 0 ? round($mttrHours / 24, 1) : 0.0;
        $mttrLabel = $counted === 0
            ? 'Belum ada data'
            : ($mttrHours >= 24 ? "{$mttrDays} Hari ({$mttrHours} Jam)" : "{$mttrHours} Jam");

        // 2. Bug Density per Modul (Top 6 modul penghasil bug)
        $totalBugs = Bug::query()->count();
        $totalModuleBugs = Bug::query()->whereNotNull('module_id')->count();

        $densityRows = Bug::query()
            ->join('modules', 'bugs.module_id', '=', 'modules.id')
            ->leftJoin('projects', 'modules.project_id', '=', 'projects.id')
            ->select(
                'modules.id as module_id',
                'modules.name as module_name',
                'projects.code as project_code',
                DB::raw('COUNT(bugs.id) as bug_count')
            )
            ->groupBy('modules.id', 'modules.name', 'projects.code')
            ->orderByDesc('bug_count')
            ->limit(6)
            ->get();

        $bugDensity = $densityRows->map(function ($row) use ($totalModuleBugs) {
            $count = (int) $row->bug_count;
            $percent = $totalModuleBugs > 0 ? round(($count / $totalModuleBugs) * 100, 1) : 0.0;

            return [
                'module_id' => (int) $row->module_id,
                'module_name' => $row->module_name,
                'project_code' => $row->project_code ?? '-',
                'bug_count' => $count,
                'percentage' => $percent,
            ];
        })->values()->all();

        // 3. Re-open Rate / Regression
        // Bug dihitung sebagai regresi jika:
        // (a) Pernah resolved (resolved_at != null) namun status kembali open/in_progress/review
        // (b) Muncul sebagai bug baru pada proyek setelah ada rilis terbaru, atau pada modul setelah ada task Done
        $reopenedBugs = Bug::query()
            ->where('status', '!=', 'resolved')
            ->whereNotNull('resolved_at')
            ->count();

        $latestReleaseByProject = RepoHistory::query()
            ->select('project_id', DB::raw('MAX(release_date) as last_release_date'))
            ->groupBy('project_id')
            ->pluck('last_release_date', 'project_id');

        $latestDoneTaskByModule = Task::query()
            ->where('status', 'done')
            ->whereNotNull('module_id')
            ->whereNotNull('completed_at')
            ->select('module_id', DB::raw('MAX(completed_at) as last_completed_at'))
            ->groupBy('module_id')
            ->pluck('last_completed_at', 'module_id');

        $postReleaseRegressions = 0;
        if ($latestReleaseByProject->isNotEmpty() || $latestDoneTaskByModule->isNotEmpty()) {
            $candidateBugs = Bug::query()
                ->where(function ($q) {
                    $q->where('status', 'resolved')->orWhereNull('resolved_at');
                })
                ->get(['id', 'project_id', 'module_id', 'reported_date', 'created_at']);

            foreach ($candidateBugs as $bug) {
                $bugCreated = Carbon::parse($bug->created_at ?? $bug->reported_date);
                $isAfterRelease = false;

                if ($bug->project_id && isset($latestReleaseByProject[$bug->project_id])) {
                    $relDate = Carbon::parse($latestReleaseByProject[$bug->project_id])->startOfDay();
                    if ($bugCreated->gt($relDate)) {
                        $isAfterRelease = true;
                    }
                }

                if (! $isAfterRelease && $bug->module_id && isset($latestDoneTaskByModule[$bug->module_id])) {
                    $doneAt = Carbon::parse($latestDoneTaskByModule[$bug->module_id]);
                    if ($bugCreated->gt($doneAt)) {
                        $isAfterRelease = true;
                    }
                }

                if ($isAfterRelease) {
                    $postReleaseRegressions++;
                }
            }
        }

        $regressionCount = $reopenedBugs + $postReleaseRegressions;
        $reopenRatePercent = $totalBugs > 0 ? round(($regressionCount / $totalBugs) * 100, 1) : 0.0;

        return [
            'mttr_hours' => $mttrHours,
            'mttr_days' => $mttrDays,
            'mttr_label' => $mttrLabel,
            'resolved_bugs_count' => $counted,
            'bug_density' => $bugDensity,
            'total_module_bugs' => $totalModuleBugs,
            'regression_count' => $regressionCount,
            'reopened_count' => $reopenedBugs,
            'post_release_regression_count' => $postReleaseRegressions,
            'reopen_rate_percent' => $reopenRatePercent,
            'total_bugs' => $totalBugs,
        ];
    }
}
