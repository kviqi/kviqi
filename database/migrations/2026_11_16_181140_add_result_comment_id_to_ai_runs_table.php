<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The comment a finished run posted its result in, so the task's conversation can show
     * the run and its result as one entry.
     */
    public function up(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->foreignId('result_comment_id')->nullable()->after('comment_id')->constrained('task_comments')->nullOnDelete();

            $table->index('result_comment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_runs', function (Blueprint $table) {
            $table->dropIndex(['result_comment_id']);
            $table->dropConstrainedForeignId('result_comment_id');
        });
    }
};
