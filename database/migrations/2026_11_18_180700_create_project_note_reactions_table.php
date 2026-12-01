<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One reaction per person on a project note, as on task comments.
     */
    public function up(): void
    {
        Schema::create('project_note_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_note_id')->constrained('project_notes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji');
            $table->timestamps();

            $table->unique(['project_note_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_note_reactions');
    }
};
