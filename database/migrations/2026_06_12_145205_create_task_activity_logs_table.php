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
        Schema::create('task_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event')->comment('created | deleted | status_changed | container_moved | secondary_container_attached | secondary_container_detached | secondary_status_changed');

            // Status snapshot columns (populated for status_changed events)
            $table->foreignId('from_status_id')->nullable()->constrained('statuses')->nullOnDelete();
            $table->string('from_status_name')->nullable();
            $table->string('from_status_type')->nullable();
            $table->foreignId('to_status_id')->nullable()->constrained('statuses')->nullOnDelete();
            $table->string('to_status_name')->nullable();
            $table->string('to_status_type')->nullable();

            // Container snapshot columns (populated for created and container_moved events)
            $table->foreignId('from_container_id')->nullable()->constrained('containers')->nullOnDelete();
            $table->foreignId('to_container_id')->nullable()->constrained('containers')->nullOnDelete();

            $table->timestamp('created_at')->nullable();

            $table->index(['task_id', 'created_at']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_activity_logs');
    }
};
