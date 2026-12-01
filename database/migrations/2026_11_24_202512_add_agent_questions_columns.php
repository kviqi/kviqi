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
        Schema::table('task_comments', function (Blueprint $table) {
            $table->string('agent_kind', 16)->nullable();
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->foreignId('asked_comment_id')->nullable()->constrained('task_comments')->nullOnDelete();
            $table->index('asked_comment_id');
        });

        Schema::table('agent_lane_rules', function (Blueprint $table) {
            $table->string('waiting_status_key', 64)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_lane_rules', function (Blueprint $table) {
            $table->dropColumn('waiting_status_key');
        });

        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropIndex(['asked_comment_id']);
            $table->dropConstrainedForeignId('asked_comment_id');
        });

        Schema::table('task_comments', function (Blueprint $table) {
            $table->dropColumn('agent_kind');
        });
    }
};
