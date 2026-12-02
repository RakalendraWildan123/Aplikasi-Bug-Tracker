<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bugs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->foreignId('module_id')
                ->nullable()
                ->constrained('modules')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('reported_by', 150)->nullable();
            $table->date('reported_date')->nullable();
            $table->enum('severity', ['critical', 'high', 'medium', 'low'])
                ->default('medium');
            $table->enum('status', ['open', 'in_progress', 'review', 'resolved', 'duplicate'])
                ->default('open');
            $table->text('root_cause')->nullable();
            $table->text('solution_notes')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->json('handover_logs')->nullable();
            $table->foreignId('converted_task_id')
                ->nullable()
                ->constrained('tasks')
                ->nullOnDelete();
            $table->foreignId('duplicate_of_bug_id')
                ->nullable()
                ->constrained('bugs')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index(['severity', 'status']);
            $table->index(['assigned_to', 'status']);
            $table->index(['status', 'severity'], 'bugs_status_severity_idx');
            $table->index('created_at', 'bugs_created_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bugs');
    }
};
