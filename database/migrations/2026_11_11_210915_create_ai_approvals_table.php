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
        Schema::create('ai_approvals', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('ai_agents')->cascadeOnDelete();
            $table->string('kind', 32);
            $table->json('action');
            $table->char('action_hash', 64);
            $table->string('status', 16)->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('expires_at');
            $table->text('result_message')->nullable();
            $table->timestamps();

            $table->index('run_id');
            $table->index(['requested_by', 'status', 'expires_at']);
            $table->index('agent_id');
            $table->index('decided_by');
        });

        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->foreignId('approval_id')->nullable()->after('run_id')->constrained('ai_approvals')->nullOnDelete();

            $table->index('approval_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table) {
            $table->dropIndex(['approval_id']);
            $table->dropConstrainedForeignId('approval_id');
        });

        Schema::dropIfExists('ai_approvals');
    }
};
