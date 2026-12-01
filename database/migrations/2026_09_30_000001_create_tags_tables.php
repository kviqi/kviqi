<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 10)->unique();
            $table->foreignId('stack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('container_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('scope_key');
            $table->string('normalized_name');
            $table->string('name');
            $table->string('color', 20);
            $table->timestamps();
            $table->unique(['stack_id', 'scope_key', 'normalized_name']);
            $table->index('container_id');
        });

        Schema::create('task_tags', function (Blueprint $table): void {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['task_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_tags');
        Schema::dropIfExists('tags');
    }
};
