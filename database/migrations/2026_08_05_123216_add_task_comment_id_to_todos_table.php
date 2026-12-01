<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('todos', function (Blueprint $table) {
            $table->foreignId('task_comment_id')
                ->nullable()
                ->after('task_id')
                ->constrained('task_comments')
                ->cascadeOnDelete();

            $table->dropUnique(['user_id', 'task_id']);
        });

        DB::statement('CREATE UNIQUE INDEX todos_user_id_task_id_unique ON todos (user_id, task_id) WHERE task_id IS NOT NULL AND task_comment_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX todos_user_id_task_comment_id_unique ON todos (user_id, task_comment_id) WHERE task_comment_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS todos_user_id_task_id_unique');
        DB::statement('DROP INDEX IF EXISTS todos_user_id_task_comment_id_unique');

        Schema::table('todos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_comment_id');
            $table->unique(['user_id', 'task_id']);
        });
    }
};
