<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A task made from a chat keeps a link to the message it came from until that message is
     * deleted. An approved `create_tasks` approval keeps the public ids of the tasks it created,
     * so its card can link to them. `tasks` has no partial indexes, so SQLite's table rebuild
     * for the foreign key loses nothing.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('source_message_id')
                ->nullable()
                ->after('parent_task_id')
                ->constrained('conversation_messages')
                ->nullOnDelete();

            $table->index('source_message_id');
        });

        Schema::table('ai_approvals', function (Blueprint $table) {
            $table->json('created_task_public_ids')->nullable()->after('result_message');
        });
    }

    /**
     * Reverse the migrations. The foreign key goes before its index, since MySQL will not drop
     * an index a foreign key still uses.
     */
    public function down(): void
    {
        Schema::table('ai_approvals', function (Blueprint $table) {
            $table->dropColumn('created_task_public_ids');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['source_message_id']);
            $table->dropIndex(['source_message_id']);
            $table->dropColumn('source_message_id');
        });
    }
};
