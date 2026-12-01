<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The project a conversation belongs to: the channel shown on the project's Chat tab, one per
 * project, which a partial unique index keeps.
 *
 * SQLite adds a foreign key by rebuilding the table, and the rebuild would keep the channel name
 * index on `stack_id` alone, without its lowered title or its condition. So that index is dropped
 * first and made again after, as `add_visibility_and_description_to_conversations_table` made it.
 */
return new class extends Migration
{
    private const string CHANNEL_TITLE_INDEX = "CREATE UNIQUE INDEX conversations_channel_title_unique ON conversations (stack_id, lower(title)) WHERE kind = 'channel'";

    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS conversations_channel_title_unique');

        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignId('container_id')->nullable()->after('stack_id')->constrained()->nullOnDelete();
        });

        DB::statement(self::CHANNEL_TITLE_INDEX);
        DB::statement("CREATE UNIQUE INDEX conversations_project_channel_unique ON conversations (container_id) WHERE kind = 'channel' AND container_id IS NOT NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS conversations_project_channel_unique');
        DB::statement('DROP INDEX IF EXISTS conversations_channel_title_unique');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('container_id');
        });

        DB::statement(self::CHANNEL_TITLE_INDEX);
    }
};
