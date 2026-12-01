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
        Schema::create('container_briefs', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 12)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued');
            $table->timestamp('ran_at')->nullable();
            $table->json('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->uuid('job_id')->nullable();
            $table->timestamps();

            $table->index(['container_id', 'status']);
            $table->index(['container_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('container_briefs');
    }
};
