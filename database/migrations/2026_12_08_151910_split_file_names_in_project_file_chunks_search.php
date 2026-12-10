<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Postgres reads a file name such as `contract.md` in a chunk's context as one word, so a search
 * for "contract" missed it. The search vector now reads dots, underscores and slashes in the
 * context as spaces, as SearchProjectFiles does with the query. Postgres splits dashed words
 * itself, and a dash in a query means "not". SQLite searches with LIKE and has no search vector.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->searchVector("to_tsvector('simple', translate(context, '._/', '   ') || ' ' || content)");
    }

    public function down(): void
    {
        $this->searchVector("to_tsvector('simple', context || ' ' || content)");
    }

    private function searchVector(string $expression): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE project_file_chunks DROP COLUMN search_vector');
        DB::statement("ALTER TABLE project_file_chunks ADD COLUMN search_vector tsvector GENERATED ALWAYS AS ({$expression}) STORED");
        DB::statement('CREATE INDEX project_file_chunks_search_vector_index ON project_file_chunks USING GIN (search_vector)');
    }
};
