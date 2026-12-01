<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A todo made from a chat message keeps a link to it until the message is deleted. Such a
     * todo has no task, so the partial unique indexes on (user_id, task_id) and
     * (user_id, task_comment_id) never see it.
     */
    public function up(): void
    {
        $this->withoutPartialIndexesOnSqlite(function (): void {
            Schema::table('todos', function (Blueprint $table) {
                $table->foreignId('conversation_message_id')
                    ->nullable()
                    ->after('task_comment_id')
                    ->constrained('conversation_messages')
                    ->nullOnDelete();

                $table->index('conversation_message_id');
            });
        });
    }

    /**
     * Reverse the migrations. The foreign key goes before its index, since MySQL will not drop
     * an index a foreign key still uses.
     */
    public function down(): void
    {
        $this->withoutPartialIndexesOnSqlite(function (): void {
            Schema::table('todos', function (Blueprint $table) {
                $table->dropForeign(['conversation_message_id']);
                $table->dropIndex(['conversation_message_id']);
                $table->dropColumn('conversation_message_id');
            });
        });
    }

    /**
     * SQLite rebuilds the table to change a foreign key, and the rebuild recreates the partial
     * unique indexes without their WHERE clause. They are dropped first and made again after.
     */
    private function withoutPartialIndexesOnSqlite(Closure $change): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            $change();

            return;
        }

        DB::statement('DROP INDEX IF EXISTS todos_user_id_task_id_unique');
        DB::statement('DROP INDEX IF EXISTS todos_user_id_task_comment_id_unique');

        $change();

        DB::statement('CREATE UNIQUE INDEX todos_user_id_task_id_unique ON todos (user_id, task_id) WHERE task_id IS NOT NULL AND task_comment_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX todos_user_id_task_comment_id_unique ON todos (user_id, task_comment_id) WHERE task_comment_id IS NOT NULL');
    }
};
