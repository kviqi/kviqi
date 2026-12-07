<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Chats that belong to a container (a project, sprint or list), newest first, for its chat panel,
 * its Ask tab and the person's chats with one agent there. A partial index, made with a statement
 * like `add_container_id_to_conversations_table` makes its channel indexes, so it works the same
 * on Postgres and SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE INDEX IF NOT EXISTS conversations_container_chats_index ON conversations (container_id, updated_at) WHERE kind = 'chat' AND container_id IS NOT NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS conversations_container_chats_index');
    }
};
