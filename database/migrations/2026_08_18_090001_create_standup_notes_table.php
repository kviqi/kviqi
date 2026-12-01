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
        Schema::create('standup_notes', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 12)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued');
            $table->timestamp('period_start');
            $table->timestamp('ran_at')->nullable();
            $table->json('pointers')->nullable();
            $table->text('error_message')->nullable();
            $table->uuid('job_id')->nullable();
            $table->timestamps();

            $table->index('stack_id');
            $table->index('user_id');
            $table->index(['user_id', 'ran_at']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('standup_notes');
    }
};
