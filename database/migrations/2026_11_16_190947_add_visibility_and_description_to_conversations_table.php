<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Only channels have a visibility. A channel's name lives in `title`, and
     * is unique per stack among channels whatever its case, which a partial index on the lowered
     * title keeps when two people create the same name at once. Postgres and SQLite both read it.
     */
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('visibility', 16)->nullable()->after('title');
            $table->string('description', 250)->nullable()->after('visibility');

            $table->index(['stack_id', 'kind', 'visibility']);
        });

        DB::statement("CREATE UNIQUE INDEX conversations_channel_title_unique ON conversations (stack_id, lower(title)) WHERE kind = 'channel'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS conversations_channel_title_unique');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['stack_id', 'kind', 'visibility']);
            $table->dropColumn(['visibility', 'description']);
        });
    }
};
