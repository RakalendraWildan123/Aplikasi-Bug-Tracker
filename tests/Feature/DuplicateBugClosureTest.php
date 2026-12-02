<?php

namespace Tests\Feature;

use App\Models\Bug;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateBugClosureTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dev = User::factory()->create([
            'role' => 'developer',
            'is_active' => true,
        ]);

        $this->project = Project::query()->create([
            'name' => 'Billing System',
            'code' => 'BILL',
            'color' => '#2563eb',
            'status' => 'active',
        ]);
    }

    public function test_bug_can_be_marked_as_duplicate_and_links_to_original_bug(): void
    {
        $original = Bug::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->dev->id,
            'title' => 'Error cetak invoice PDF',
            'severity' => 'high',
            'status' => 'in_progress',
            'reported_date' => now()->toDateString(),
        ]);

        $duplicate = Bug::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->dev->id,
            'title' => 'PDF invoice gagal dicetak',
            'severity' => 'medium',
            'status' => 'open',
            'reported_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->dev)
            ->putJson(route('bugs.update', $duplicate), [
                'status' => 'duplicate',
                'duplicate_of_bug_id' => $original->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('bug.status', 'duplicate')
            ->assertJsonPath('bug.duplicate_of_bug_id', $original->id);

        $this->assertSame($original->id, $duplicate->fresh()->duplicateOf?->id);

        $origCode = 'BUG-' . str_pad((string) $original->id, 3, '0', STR_PAD_LEFT);
        $this->actingAs($this->dev)
            ->get(route('bugs.index'))
            ->assertOk()
            ->assertSee("Duplikat dari #{$origCode}");
    }

    public function test_marking_duplicate_requires_valid_non_self_original_bug(): void
    {
        $bug = Bug::query()->create([
            'project_id' => $this->project->id,
            'created_by' => $this->dev->id,
            'title' => 'Bug tunggal',
            'severity' => 'low',
            'status' => 'open',
            'reported_date' => now()->toDateString(),
        ]);

        // Tanpa duplicate_of_bug_id -> 422
        $this->actingAs($this->dev)
            ->putJson(route('bugs.update', $bug), [
                'status' => 'duplicate',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('duplicate_of_bug_id');

        // Menunjuk diri sendiri -> 422
        $this->actingAs($this->dev)
            ->putJson(route('bugs.update', $bug), [
                'status' => 'duplicate',
                'duplicate_of_bug_id' => $bug->id,
            ])
            ->assertStatus(422);
    }
}
