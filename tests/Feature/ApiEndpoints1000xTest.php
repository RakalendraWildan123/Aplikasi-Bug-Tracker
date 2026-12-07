<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\RepoHistory;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiEndpoints1000xTest extends TestCase
{
    use RefreshDatabase;

    private const ITERATIONS = 1000;

    private function resetApiTestData(): void
    {
        RepoHistory::query()->delete();
        Bug::query()->delete();
        Task::query()->delete();
        Module::query()->delete();
        Project::query()->delete();
        DB::table('notifications')->delete();
    }

    public function test_api_webhooks_git_all_scenarios_1000x(): void
    {
        $this->resetApiTestData();

        $projectA = Project::factory()->create([
            'code' => 'APIA',
            'api_key' => 'bt_api_test_key_project_a',
        ]);
        $projectB = Project::factory()->create([
            'code' => 'APIB',
            'api_key' => 'bt_api_test_key_project_b',
        ]);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $this->flushHeaders();
            $mode = $i % 7;

            if ($mode === 0) {
                // Skenario 1: Unauthorized (tanpa key & key salah)
                $this->postJson('/api/webhooks/git', ['message' => 'test'])
                    ->assertStatus(401)
                    ->assertJson(['success' => false]);

                $this->withHeaders(['X-API-Key' => 'bt_invalid_key'])
                    ->postJson('/api/webhooks/git', ['message' => 'test'])
                    ->assertStatus(401);

                continue;
            }

            if ($mode === 1) {
                // Skenario 2: GitHub commits[] via X-API-Key + [TASK-id] menggeser status ke review & catat RepoHistory
                $task = Task::factory()->create([
                    'project_id' => $projectA->id,
                    'status' => 'in_progress',
                ]);
                $hash = str_pad(dechex($i), 12, 'a', STR_PAD_LEFT);

                $res = $this->withHeaders(['X-API-Key' => $projectA->api_key])
                    ->postJson('/api/webhooks/git', [
                        'ref' => 'refs/heads/feat/api-test',
                        'commits' => [[
                            'id' => $hash,
                            'message' => "[TASK-{$task->id}] Perbaikan flow #{$i}",
                            'author' => ['name' => 'Dev GitHub'],
                            'timestamp' => now()->toIso8601String(),
                        ]],
                    ]);

                $res->assertOk()
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('project', 'APIA')
                    ->assertJsonPath('branch', 'feat/api-test')
                    ->assertJsonPath("updated_tasks.{$task->id}", 'review');

                $this->assertSame('review', $task->fresh()->status);
                $this->assertDatabaseHas('repo_histories', [
                    'project_id' => $projectA->id,
                    'commit_hash' => $hash,
                    'task_id' => $task->id,
                    'branch_name' => 'feat/api-test',
                ]);

                continue;
            }

            if ($mode === 2) {
                // Skenario 3: GitLab X-Gitlab-Token + head_commit + [BUG-id] + propagasi ke converted_task_id
                $linkedTask = Task::factory()->create([
                    'project_id' => $projectA->id,
                    'status' => 'todo',
                ]);
                $bug = Bug::factory()->create([
                    'project_id' => $projectA->id,
                    'status' => 'in_progress',
                    'converted_task_id' => $linkedTask->id,
                ]);
                $hash = str_pad(dechex($i), 12, 'b', STR_PAD_LEFT);

                $res = $this->withHeaders(['X-Gitlab-Token' => $projectA->api_key])
                    ->postJson('/api/webhooks/git', [
                        'ref' => 'refs/heads/hotfix',
                        'head_commit' => [
                            'sha' => $hash,
                            'message' => "[BUG-{$bug->id}] Fix bug #{$i}",
                            'author' => 'Dev GitLab',
                        ],
                    ]);

                $res->assertOk()
                    ->assertJsonPath("updated_bugs.{$bug->id}", 'review')
                    ->assertJsonPath("updated_tasks.{$linkedTask->id}", 'review');

                $this->assertSame('review', $bug->fresh()->status);
                $this->assertSame('review', $linkedTask->fresh()->status);

                continue;
            }

            if ($mode === 3) {
                // Skenario 4: Tag release (refs/tags/vX.Y.Z) via Bearer Token + generic message payload
                $hash = str_pad(dechex($i), 12, 'c', STR_PAD_LEFT);
                $res = $this->withToken($projectA->api_key)
                    ->postJson('/api/webhooks/git', [
                        'ref' => "refs/tags/v1.0.{$i}",
                        'branch' => 'release',
                        'commit_hash' => $hash,
                        'message' => "Release tag v1.0.{$i}",
                        'author' => 'Release Bot',
                    ]);

                $res->assertOk()
                    ->assertJsonPath('branch', 'release');

                $this->assertDatabaseHas('repo_histories', [
                    'project_id' => $projectA->id,
                    'commit_hash' => $hash,
                    'release_tags' => "v1.0.{$i}",
                    'branch_name' => 'release',
                ]);

                continue;
            }

            if ($mode === 4) {
                // Skenario 5: Tugas done & bug resolved TIDAK turun ke review
                $doneTask = Task::factory()->create([
                    'project_id' => $projectA->id,
                    'status' => 'done',
                ]);
                $resolvedBug = Bug::factory()->create([
                    'project_id' => $projectA->id,
                    'status' => 'resolved',
                ]);

                $res = $this->withHeaders(['X-Project-Key' => $projectA->api_key])
                    ->postJson('/api/webhooks/git', [
                        'message' => "[TASK-{$doneTask->id}] [BUG-{$resolvedBug->id}] Post-release commit #{$i}",
                    ]);

                $res->assertOk()
                    ->assertJsonPath("updated_tasks.{$doneTask->id}", 'done')
                    ->assertJsonPath("updated_bugs.{$resolvedBug->id}", 'resolved');

                continue;
            }

            if ($mode === 5) {
                // Skenario 6: Isolasi lintas proyek (tiket projectB tidak boleh terubah oleh key projectA)
                $foreignTask = Task::factory()->create([
                    'project_id' => $projectB->id,
                    'status' => 'todo',
                ]);
                $foreignBug = Bug::factory()->create([
                    'project_id' => $projectB->id,
                    'status' => 'open',
                ]);

                $res = $this->postJson('/api/webhooks/git', [
                    'api_key' => $projectA->api_key,
                    'message' => "[TASK-{$foreignTask->id}] [BUG-{$foreignBug->id}] Cross project #{$i}",
                ]);

                $res->assertOk()
                    ->assertJsonPath('updated_tasks', [])
                    ->assertJsonPath('updated_bugs', []);

                $this->assertSame('todo', $foreignTask->fresh()->status);
                $this->assertSame('open', $foreignBug->fresh()->status);

                continue;
            }

            // Skenario 7: Idempoten commit_hash (tidak duplikat) & payload kosong
            $dupHash = str_pad(dechex($i), 12, 'd', STR_PAD_LEFT);
            $payload = [
                'message' => "Idempotent commit #{$i}",
                'commit_hash' => $dupHash,
            ];
            $this->withHeaders(['X-API-Key' => $projectA->api_key])->postJson('/api/webhooks/git', $payload)->assertOk();
            $this->withHeaders(['X-API-Key' => $projectA->api_key])->postJson('/api/webhooks/git', $payload)->assertOk();
            $this->assertSame(1, RepoHistory::query()->where('commit_hash', $dupHash)->count());
        }

        $this->assertGreaterThan(0, RepoHistory::query()->count());
        $this->resetApiTestData();
        $this->assertDatabaseCount('repo_histories', 0);
        $this->assertDatabaseCount('bugs', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_api_errors_endpoint_all_scenarios_1000x(): void
    {
        $this->resetApiTestData();

        $projectA = Project::factory()->create([
            'code' => 'ERRA',
            'api_key' => 'bt_err_test_key_a',
        ]);
        $projectB = Project::factory()->create([
            'code' => 'ERRB',
            'api_key' => 'bt_err_test_key_b',
        ]);
        $moduleA = Module::factory()->create(['project_id' => $projectA->id, 'name' => 'Auth Module']);
        $moduleB = Module::factory()->create(['project_id' => $projectB->id, 'name' => 'Billing Module']);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $this->flushHeaders();
            $mode = $i % 6;

            if ($mode === 0) {
                // Unauthorized
                $this->postJson('/api/errors', ['title' => 'Err'])->assertStatus(401);
                $this->withHeaders(['X-API-Key' => 'wrong_key'])
                    ->postJson('/api/errors', ['title' => 'Err'])
                    ->assertStatus(401);

                continue;
            }

            if ($mode === 1) {
                // Validasi 422: tanpa title/message/error & severity tidak valid
                $this->withHeaders(['X-API-Key' => $projectA->api_key])
                    ->postJson('/api/errors', ['title' => '   '])
                    ->assertStatus(422);

                $this->withHeaders(['X-API-Key' => $projectA->api_key])
                    ->postJson('/api/errors', [
                        'title' => "Invalid severity #{$i}",
                        'severity' => 'extreme',
                    ])
                    ->assertStatus(422)
                    ->assertJsonValidationErrors(['severity']);

                continue;
            }

            if ($mode === 2) {
                // Buat bug via field title + X-API-Key + module_id milik projectA
                $res = $this->withHeaders(['X-API-Key' => $projectA->api_key])
                    ->postJson('/api/errors', [
                        'title' => "Exception 500 Title #{$i}",
                        'module_id' => $moduleA->id,
                        'status_code' => 500,
                        'environment' => 'production',
                        'url' => '/api/checkout',
                        'file' => 'app/Http/Controllers/CheckoutController.php',
                        'line' => 42,
                        'stack_trace' => 'RuntimeException at line 42',
                    ]);

                $res->assertStatus(201)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('bug.project_id', $projectA->id)
                    ->assertJsonPath('bug.module_id', $moduleA->id)
                    ->assertJsonPath('bug.severity', 'critical')
                    ->assertJsonPath('bug.status', 'open');

                continue;
            }

            if ($mode === 3) {
                // Buat bug via field message + Bearer token + array trace
                $res = $this->withToken($projectA->api_key)
                    ->postJson('/api/errors', [
                        'message' => "Database timeout #{$i}",
                        'severity' => 'high',
                        'endpoint' => '/reports/export',
                        'trace' => [['file' => 'ReportController.php', 'line' => 99]],
                        'reported_by' => 'Monitor Agent',
                    ]);

                $res->assertStatus(201)
                    ->assertJsonPath('bug.severity', 'high')
                    ->assertJsonPath('bug.reported_by', 'Monitor Agent');

                continue;
            }

            if ($mode === 4) {
                // Buat bug via field error + body api_key
                $res = $this->postJson('/api/errors', [
                    'api_key' => $projectA->api_key,
                    'error' => "Unhandled promise rejection #{$i}",
                    'severity' => 'medium',
                ]);

                $res->assertStatus(201)
                    ->assertJsonPath('bug.severity', 'medium')
                    ->assertJsonPath('bug.reported_by', 'Error Receiver API');

                continue;
            }

            // Skenario 6: module_id dari proyek lain diabaikan (module_id menjadi null)
            $res = $this->withHeaders(['X-Project-Key' => $projectA->api_key])
                ->postJson('/api/errors', [
                    'title' => "Cross module guard #{$i}",
                    'module_id' => $moduleB->id,
                    'severity' => 'low',
                ]);

            $res->assertStatus(201)
                ->assertJsonPath('bug.project_id', $projectA->id)
                ->assertJsonPath('bug.module_id', null)
                ->assertJsonPath('bug.severity', 'low');
        }

        $this->assertGreaterThan(0, Bug::query()->count());
        $this->resetApiTestData();
        $this->assertDatabaseCount('bugs', 0);
    }

    public function test_api_webhooks_errors_endpoint_all_scenarios_1000x(): void
    {
        $this->resetApiTestData();

        $project = Project::factory()->create([
            'code' => 'WHERR',
            'api_key' => 'bt_wh_err_test_key',
        ]);
        $module = Module::factory()->create(['project_id' => $project->id, 'name' => 'Payment']);

        for ($i = 1; $i <= self::ITERATIONS; $i++) {
            $this->flushHeaders();
            $mode = $i % 4;

            if ($mode === 0) {
                $this->postJson('/api/webhooks/errors', ['title' => 'No key'])
                    ->assertStatus(401);

                continue;
            }

            if ($mode === 1) {
                $this->withHeaders(['X-API-Key' => $project->api_key])
                    ->postJson('/api/webhooks/errors', ['message' => ''])
                    ->assertStatus(422);

                continue;
            }

            if ($mode === 2) {
                $res = $this->withHeaders(['X-API-Key' => $project->api_key])
                    ->postJson('/api/webhooks/errors', [
                        'title' => "Webhook Error #{$i}",
                        'module_id' => $module->id,
                        'status_code' => 502,
                        'environment' => 'staging',
                        'endpoint' => '/webhook/payment',
                        'severity' => 'high',
                    ]);

                $res->assertStatus(201)
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('bug.module_id', $module->id)
                    ->assertJsonPath('bug.severity', 'high');

                continue;
            }

            $res = $this->withToken($project->api_key)
                ->postJson('/api/webhooks/errors', [
                    'error' => "Sentry alert #{$i}",
                    'trace' => ['frame1', 'frame2'],
                    'reported_by' => 'Sentry Webhook',
                ]);

            $res->assertStatus(201)
                ->assertJsonPath('bug.severity', 'critical')
                ->assertJsonPath('bug.reported_by', 'Sentry Webhook');
        }

        $this->assertSame(500, Bug::query()->count());
        $this->resetApiTestData();
        $this->assertDatabaseCount('bugs', 0);
    }
}
