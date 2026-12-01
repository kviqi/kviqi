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
        Schema::create('ai_repositories', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('remote_url', 500)->nullable();
            $table->string('default_branch')->default('main');
            $table->json('setup_commands');
            $table->json('test_commands');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['stack_id', 'name']);
            $table->index('created_by');
        });

        Schema::create('container_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('container_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('repository_id')->constrained('ai_repositories')->cascadeOnDelete();
            $table->timestamps();

            $table->index('repository_id');
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->foreign('repository_id')->references('id')->on('ai_repositories')->nullOnDelete();

            $table->index('repository_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropForeign(['repository_id']);
            $table->dropIndex(['repository_id']);
        });

        Schema::dropIfExists('container_repositories');
        Schema::dropIfExists('ai_repositories');
    }
};
