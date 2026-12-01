<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outside MCP servers a stack's admins connect, the tools each one offers with what runs may do
 * with them, and which agents and runtimes they are granted to. A run reaches a connection's
 * tools only through kviqi's tool gateway, so its token never leaves the server.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_connections', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 60);
            $table->string('slug', 24);
            $table->string('url', 2048);
            $table->text('token')->nullable();
            $table->timestamp('tools_refreshed_at')->nullable();
            $table->string('refresh_error', 500)->nullable();
            $table->timestamps();

            $table->unique(['stack_id', 'slug']);
        });

        Schema::create('ai_connection_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('ai_connections')->cascadeOnDelete();
            $table->string('name');
            $table->string('gateway_name', 52);
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->json('input_schema');
            $table->boolean('is_read_only')->default(false);
            $table->string('mode', 16);
            $table->timestamps();

            $table->unique(['connection_id', 'name']);
            $table->unique(['connection_id', 'gateway_name']);
        });

        Schema::create('ai_connection_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('ai_connections')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('ai_agents')->cascadeOnDelete();
            $table->foreignId('runtime_id')->nullable()->constrained('ai_runtimes')->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['connection_id', 'agent_id']);
            $table->unique(['connection_id', 'runtime_id']);
            $table->index('agent_id');
            $table->index('runtime_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_connection_grants');
        Schema::dropIfExists('ai_connection_tools');
        Schema::dropIfExists('ai_connections');
    }
};
