<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When an agent changes a task, `user_id` is the agent and this is the person who started it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_activity_logs', function (Blueprint $table) {
            $table->foreignId('on_behalf_of_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_activity_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('on_behalf_of_user_id');
        });
    }
};
