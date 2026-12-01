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
        $this->dropUniqueNameIndex();

        Schema::table('ai_agents', function (Blueprint $table) {
            $table->foreignId('owner_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->foreignId('runtime_id')->nullable()->after('owner_user_id')->constrained('ai_runtimes')->nullOnDelete();
            $table->string('tool', 32)->nullable()->after('runtime_id');

            $table->index('owner_user_id');
            $table->index('runtime_id');
        });

        $this->createUniqueNameIndex();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropUniqueNameIndex();

        Schema::table('ai_agents', function (Blueprint $table) {
            $table->dropIndex(['owner_user_id']);
            $table->dropIndex(['runtime_id']);
            $table->dropConstrainedForeignId('runtime_id');
            $table->dropConstrainedForeignId('owner_user_id');
            $table->dropColumn('tool');
        });

        $this->createUniqueNameIndex();
    }

    /**
     * Changing foreign keys rebuilds the table on SQLite, which loses this index's
     * WHERE clause. A deleted agent's name would then stay taken, so drop the index
     * first and create it again afterwards.
     */
    private function dropUniqueNameIndex(): void
    {
        DB::statement('DROP INDEX ai_agents_stack_id_name_unique');
    }

    private function createUniqueNameIndex(): void
    {
        DB::statement('CREATE UNIQUE INDEX ai_agents_stack_id_name_unique ON ai_agents (stack_id, name) WHERE deleted_at IS NULL');
    }
};
