<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Full-text indexes for Scout's database engine. Skipped on drivers that
     * do not support full-text indexes (e.g. SQLite used in tests).
     */
    public function up(): void
    {
        if (! $this->supportsFullText()) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            $table->fullText(['title', 'description']);
        });

        Schema::table('containers', function (Blueprint $table) {
            $table->fullText(['name', 'description']);
        });

        Schema::table('task_comments', function (Blueprint $table) {
            $table->fullText(['body']);
        });

        Schema::table('todos', function (Blueprint $table) {
            $table->fullText(['title', 'description']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! $this->supportsFullText()) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropFullText(['title', 'description']);
        });

        Schema::table('containers', function (Blueprint $table) {
            $table->dropFullText(['name', 'description']);
        });

        Schema::table('task_comments', function (Blueprint $table) {
            $table->dropFullText(['body']);
        });

        Schema::table('todos', function (Blueprint $table) {
            $table->dropFullText(['title', 'description']);
        });
    }

    private function supportsFullText(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'], true);
    }
};
