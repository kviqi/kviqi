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
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            // One conversation per pair of users, like a direct message. Null for group chats later.
            $table->string('pair_key', 64)->nullable()->unique();
            $table->timestamps();

            $table->index('stack_id');
        });

        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->string('kind', 16)->default('message');
            $table->text('body');
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
            $table->index('user_id');
            $table->index('task_id');
            $table->index('run_id');
        });

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Read state is by message id, so a message never counts as read for sharing a second with a read.
            $table->foreignId('last_read_message_id')->nullable()->constrained('conversation_messages')->nullOnDelete();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->index(['user_id', 'conversation_id']);
            $table->index('last_read_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
    }
};
