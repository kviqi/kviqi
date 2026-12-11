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
        Schema::create('email_notification_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24);
            $table->text('title');
            $table->text('body')->nullable();
            $table->string('url', 500);
            $table->string('actor_name')->nullable();
            $table->string('notification_id', 36)->nullable();
            $table->foreignId('conversation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_message_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('approval_id')->nullable()->constrained('ai_approvals')->cascadeOnDelete();
            $table->timestamp('send_after')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'sent_at', 'skipped_at']);
            $table->index(['sent_at', 'skipped_at', 'send_after']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_notification_items');
    }
};
