<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MinioStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_minio_disk_configuration_and_media_storage_url_work(): void
    {
        Config::set('filesystems.media_disk', 'minio');
        Config::set('filesystems.disks.minio.url', 'http://127.0.0.1:9000/bug-tracker');

        Storage::fake('minio');

        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();

        $bugFile = UploadedFile::fake()->image('screenshot-bug.png', 200, 200);
        $this->actingAs($admin)->post('/bugs', [
            'project_id' => $project->id,
            'title' => 'Bug Upload ke MinIO',
            'severity' => 'high',
            'status' => 'open',
            'attachment' => $bugFile,
        ])->assertRedirect(route('bugs.index'));

        $bug = Bug::query()->where('title', 'Bug Upload ke MinIO')->firstOrFail();
        $this->assertNotNull($bug->attachment_path);
        Storage::disk('minio')->assertExists($bug->attachment_path);
        $this->assertStringContainsString('http://127.0.0.1:9000/bug-tracker/', (string) $bug->attachment_url);

        $taskFile = UploadedFile::fake()->create('spec.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->postJson('/tasks', [
            'project_id' => $project->id,
            'title' => 'Task Upload ke MinIO',
            'task_type' => 'feature',
            'status' => 'todo',
            'attachment' => $taskFile,
        ])->assertCreated();

        $task = Task::query()->where('title', 'Task Upload ke MinIO')->firstOrFail();
        $this->assertNotNull($task->attachment_path);
        Storage::disk('minio')->assertExists($task->attachment_path);
        $this->assertStringContainsString('http://127.0.0.1:9000/bug-tracker/', (string) $task->attachment_url);

        $this->assertSame('minio', MediaStorage::diskName());
    }
}
