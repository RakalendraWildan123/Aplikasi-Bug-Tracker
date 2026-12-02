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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 150)->unique();
            $table->text('description')->nullable();
            $table->string('repo_url', 255)->nullable();
            $table->string('api_key', 64)->nullable()->unique();
            $table->enum('status', ['active', 'maintenance', 'archived'])
                ->default('active')
                ->index();
            $table->string('color', 50);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
