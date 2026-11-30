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
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('attachment_path', 255)->nullable()->after('blocker_notes');
            $table->string('attachment_name', 255)->nullable()->after('attachment_path');
        });

        Schema::table('bugs', function (Blueprint $table) {
            $table->string('attachment_path', 255)->nullable()->after('solution_notes');
            $table->string('attachment_name', 255)->nullable()->after('attachment_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_name']);
        });

        Schema::table('bugs', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_name']);
        });
    }
};
