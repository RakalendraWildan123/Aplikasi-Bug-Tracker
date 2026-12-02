<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicalPerformanceMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_evaluations_compute_mttr_bug_density_and_regression_rate(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['code' => 'TECH']);
        $authModule = Module::factory()->create(['project_id' => $project->id, 'name' => 'Autentikasi']);
        $reportModule = Module::factory()->create(['project_id' => $project->id, 'name' => 'Laporan']);

        // Bug 1: resolved in 6 hours
        Bug::factory()->create([
            'project_id' => $project->id,
            'module_id' => $authModule->id,
            'status' => 'resolved',
            'reported_date' => '2026-12-01',
            'created_at' => '2026-12-01 00:00:00',
            'resolved_at' => '2026-12-01 06:00:00',
        ]);

        // Release on 2026-12-01
        RepoHistory::create([
            'project_id' => $project->id,
            'release_date' => '2026-12-01',
            'release_tags' => 'v1.0.0',
            'branch_name' => 'main',
            'commit_hash' => '1234567890abcdef',
            'summary_changes' => 'Initial release',
        ]);

        // Bug 2 & 3 on Laporan module (created after release -> regressions, plus 1 reopened)
        Bug::factory()->create([
            'project_id' => $project->id,
            'module_id' => $reportModule->id,
            'status' => 'open',
            'reported_date' => '2026-12-02',
            'created_at' => '2026-12-02 09:00:00',
            'resolved_at' => '2026-12-01 18:00:00', // reopened bug
        ]);

        Bug::factory()->create([
            'project_id' => $project->id,
            'module_id' => $reportModule->id,
            'status' => 'open',
            'reported_date' => '2026-12-02',
            'created_at' => '2026-12-02 10:00:00',
            'resolved_at' => null, // post-release regression
        ]);

        $dashResponse = $this->actingAs($user)->getJson('/dashboard');
        $dashResponse->assertOk()
            ->assertJsonPath('technical_metrics.mttr_hours', 6)
            ->assertJsonPath('technical_metrics.resolved_bugs_count', 1)
            ->assertJsonPath('technical_metrics.total_module_bugs', 3)
            ->assertJsonPath('technical_metrics.regression_count', 2)
            ->assertJsonPath('technical_metrics.reopened_count', 1)
            ->assertJsonPath('technical_metrics.post_release_regression_count', 1);

        $density = $dashResponse->json('technical_metrics.bug_density');
        $this->assertSame('Laporan', $density[0]['module_name']);
        $this->assertEquals(66.7, $density[0]['percentage']);

        // Also visible on HTML Dashboard & Evaluations views
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('MTTR (Rata-rata Penyelesaian)')
            ->assertSee('Bug Density per Modul')
            ->assertSee('Re-open / Regression Rate');

        $this->actingAs($user)->get('/evaluations')
            ->assertOk()
            ->assertSee('MTTR (Rata-rata Penyelesaian)')
            ->assertSee('Bug Density per Modul')
            ->assertSee('Re-open / Regression Rate');
    }
}
