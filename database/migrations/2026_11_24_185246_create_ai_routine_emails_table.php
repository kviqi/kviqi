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
        Schema::create('ai_routine_emails', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('routine_id')->constrained('ai_routines')->cascadeOnDelete();
            $table->foreignId('run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->foreignId('approval_id')->nullable()->constrained('ai_approvals')->nullOnDelete();
            $table->string('source', 16);
            $table->json('to');
            $table->string('subject');
            $table->text('body')->nullable();
            $table->string('status', 24);
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('stack_id');
            $table->index(['routine_id', 'id']);
            $table->index('run_id');
            $table->index('approval_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_routine_emails');
    }
};
