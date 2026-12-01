<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skills: on-demand know-how for agents, in the Agent Skills format (a name, a description, the
 * instructions and optional reference files). A skill belongs to a workspace (stack), a project
 * (container) or one agent. A name is unique within each of those, which three partial unique
 * indexes keep, since a plain unique index would count every workspace skill's empty columns as
 * different.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('container_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 64);
            $table->string('description', 1024);
            $table->longText('instructions');
            $table->json('files')->nullable();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX skills_workspace_name_unique ON skills (stack_id, name) WHERE container_id IS NULL AND agent_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX skills_project_name_unique ON skills (container_id, name) WHERE container_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX skills_agent_name_unique ON skills (agent_id, name) WHERE agent_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skills');
    }
};
