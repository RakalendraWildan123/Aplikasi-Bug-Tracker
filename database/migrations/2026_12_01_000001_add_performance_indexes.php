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
        Schema::table('bugs', function (Blueprint $table) {
            if (! Schema::hasIndex('bugs', 'bugs_status_severity_idx')) {
                $table->index(['status', 'severity'], 'bugs_status_severity_idx');
            }
            if (! Schema::hasIndex('bugs', 'bugs_created_at_idx')) {
                $table->index('created_at', 'bugs_created_at_idx');
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasIndex('tasks', 'tasks_status_updated_idx')) {
                $table->index(['status', 'updated_at'], 'tasks_status_updated_idx');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasIndex('users', 'users_role_active_idx')) {
                $table->index(['role', 'is_active'], 'users_role_active_idx');
            }
        });

        Schema::table('repo_histories', function (Blueprint $table) {
            if (! Schema::hasIndex('repo_histories', 'repo_histories_release_date_idx')) {
                $table->index('release_date', 'repo_histories_release_date_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bugs', function (Blueprint $table) {
            if (Schema::hasIndex('bugs', 'bugs_status_severity_idx')) {
                $table->dropIndex('bugs_status_severity_idx');
            }
            if (Schema::hasIndex('bugs', 'bugs_created_at_idx')) {
                $table->dropIndex('bugs_created_at_idx');
            }
        });

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasIndex('tasks', 'tasks_status_updated_idx')) {
                $table->dropIndex('tasks_status_updated_idx');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasIndex('users', 'users_role_active_idx')) {
                $table->dropIndex('users_role_active_idx');
            }
        });

        Schema::table('repo_histories', function (Blueprint $table) {
            if (Schema::hasIndex('repo_histories', 'repo_histories_release_date_idx')) {
                $table->dropIndex('repo_histories_release_date_idx');
            }
        });
    }
};
