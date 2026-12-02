<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Module;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookAndErrorReceiverApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_auto_generates_api_key_and_can_regenerate(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $project = Project::factory()->create(['name' => 'Portal API']);
        $this->assertNotEmpty($project->api_key);
        $this->assertStringStartsWith('bt_', $project->api_key);

        $oldKey = $project->api_key;

        $response = $this->actingAs($admin)
            ->postJson(route('projects.regenerate-key', $project));

        $response->assertOk()
            ->assertJsonStructure(['message', 'api_key']);

        $newKey = $project->fresh()->api_key;
        $this->assertNotSame($oldKey, $newKey);
        $this->assertStringStartsWith('bt_', $newKey);
    }

    public function test_git_webhook_rejects_invalid_api_key(): void
    {
        $this->postJson('/api/webhooks/git', [
            'ref' => 'refs/heads/main',
            'commits' => [
                ['id' => 'abc1234', 'message' => 'fix: test [BUG-001]'],
            ],
        ])->assertUnauthorized();
    }

    public function test_git_webhook_logs_commit_and_moves_bug_and_task_to_review(): void
    {
        $project = Project::factory()->create(['code' => 'WEBAPP']);
        $module = Module::factory()->create(['project_id' => $project->id]);

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'module_id' => $module->id,
            'status' => 'in_progress',
        ]);

        $bug = Bug::factory()->create([
            'project_id' => $project->id,
            'module_id' => $module->id,
            'status' => 'open',
            'converted_task_id' => null,
        ]);

        $bugTag = 'BUG-' . str_pad((string) $bug->id, 3, '0', STR_PAD_LEFT);
        $taskTag = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);

        $response = $this->withHeaders([
            'X-API-Key' => $project->api_key,
        ])->postJson('/api/webhooks/git', [
            'ref' => 'refs/heads/fix/login-validation',
            'commits' => [
                [
                    'id' => '9f8e7d6c5b4a3210',
                    'message' => "fix: perbaiki validasi login [{$bugTag}] [{$taskTag}]",
                    'author' => ['name' => 'Raka Pratama'],
                    'timestamp' => '2026-12-02T13:45:00+07:00',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('branch', 'fix/login-validation');

        $bug->refresh();
        $task->refresh();

        $this->assertSame('review', $bug->status);
        $this->assertIsArray($bug->handover_logs);
        $this->assertSame('git_commit', $bug->handover_logs[0]['type']);
        $this->assertSame('9f8e7d6c5b4a', $bug->handover_logs[0]['commit_hash']);
        $this->assertSame('fix/login-validation', $bug->handover_logs[0]['branch']);
        $this->assertSame('Raka Pratama', $bug->handover_logs[0]['author']);

        $this->assertSame('review', $task->status);
        $this->assertIsArray($task->handover_logs);
        $this->assertSame('git_commit', $task->handover_logs[0]['type']);
        $this->assertSame('fix/login-validation', $task->handover_logs[0]['branch']);
    }

    public function test_error_receiver_api_creates_bug_with_stack_trace(): void
    {
        $project = Project::factory()->create(['code' => 'CLIENT']);
        $module = Module::factory()->create(['project_id' => $project->id]);

        $this->postJson('/api/errors', ['message' => 'Unauthorized test'])
            ->assertUnauthorized();

        $this->withHeaders(['X-API-Key' => $project->api_key])
            ->postJson('/api/errors', [])
            ->assertStatus(422);

        $response = $this->withHeaders([
            'X-API-Key' => $project->api_key,
        ])->postJson('/api/errors', [
            'title' => 'SQLSTATE[42S02]: Base table or view not found',
            'status_code' => 500,
            'environment' => 'production',
            'url' => 'https://client.app/checkout',
            'file' => '/var/www/app/Http/Controllers/OrderController.php',
            'line' => 42,
            'module_id' => $module->id,
            'stack_trace' => "#0 /var/www/vendor/laravel/framework/Pipeline.php(183): OrderController->store()\n#1 {main}",
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('bug.status', 'open')
            ->assertJsonPath('bug.severity', 'critical');

        $bug = Bug::query()->where('project_id', $project->id)->latest('id')->first();
        $this->assertNotNull($bug);
        $this->assertSame('Error Receiver API', $bug->reported_by);
        $this->assertStringContainsString('HTTP Status: 500', $bug->description);
        $this->assertStringContainsString('Stack Trace:', $bug->description);
        $this->assertStringContainsString('OrderController->store()', $bug->description);
    }
}
