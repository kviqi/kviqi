<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_files', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('container_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('task_comments')->nullOnDelete();
            $table->string('name');
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedInteger('chunk_count')->default(0);
            $table->unsignedInteger('text_characters')->default(0);
            $table->string('status', 16)->default('processing');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['container_id', 'deleted_at']);
            $table->index('task_id');
        });

        Schema::create('project_file_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('project_files')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('disk', 32);
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('sha256', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['file_id', 'number']);
        });

        Schema::table('project_files', function (Blueprint $table) {
            $table->foreign('current_version_id')->references('id')->on('project_file_versions')->nullOnDelete();
        });

        Schema::create('project_file_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('project_files')->cascadeOnDelete();
            $table->foreignId('version_id')->constrained('project_file_versions')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('heading')->nullable();
            $table->unsignedInteger('page')->nullable();
            $table->text('context');
            $table->text('content');

            $table->unique(['file_id', 'number']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE project_file_chunks ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (to_tsvector('simple', context || ' ' || content)) STORED");
            DB::statement('CREATE INDEX project_file_chunks_search_vector_index ON project_file_chunks USING GIN (search_vector)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_file_chunks');

        Schema::table('project_files', function (Blueprint $table) {
            $table->dropForeign(['current_version_id']);
        });

        Schema::dropIfExists('project_file_versions');
        Schema::dropIfExists('project_files');
    }
};
