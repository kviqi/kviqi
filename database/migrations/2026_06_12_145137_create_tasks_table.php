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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('container_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_task_id')->nullable()->constrained('tasks')->restrictOnDelete();
            $table->foreignId('status_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->comment('bug | task | idea | notes');
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('time_estimate_minutes')->nullable();
            $table->unsignedInteger('sprint_points')->nullable();
            $table->string('priority')->nullable()->comment('low | medium | high | urgent');
            $table->string('roi')->nullable()->comment('low | medium | high');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['container_id', 'status_id', 'sort_order']);
            $table->index(['parent_task_id', 'sort_order']);
            $table->index('due_date');
            $table->index('status_id');
            $table->index('team_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
