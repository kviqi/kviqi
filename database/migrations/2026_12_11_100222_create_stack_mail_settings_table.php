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
        Schema::create('stack_mail_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 16);
            $table->string('from_address');
            $table->string('from_name')->nullable();
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('scheme', 16)->nullable();
            $table->string('username')->nullable();
            $table->text('secret')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stack_mail_settings');
    }
};
