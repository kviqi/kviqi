<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 8)->unique();
            $table->string('type')->comment('sprint | project | list');
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('status_set_id')->constrained()->restrictOnDelete();
            $table->foreignId('sprint_series_id')->nullable()->constrained('sprint_series')->cascadeOnDelete();
            $table->string('sprint_series_role')->nullable()->comment('null | backlog');
            $table->unsignedSmallInteger('series_sequence')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('stack_id');
            $table->index('type');
            $table->index('status_set_id');
            $table->index('sprint_series_id');
            $table->unique(['sprint_series_id', 'sprint_series_role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
