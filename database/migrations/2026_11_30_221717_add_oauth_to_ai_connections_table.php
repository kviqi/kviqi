<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How kviqi signs in to a connection: with a bearer token, or with OAuth, whose tokens it
     * keeps encrypted and renews itself.
     */
    public function up(): void
    {
        Schema::table('ai_connections', function (Blueprint $table) {
            $table->string('auth', 16)->default('token')->after('url');
            $table->text('oauth')->nullable()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('ai_connections', function (Blueprint $table) {
            $table->dropColumn(['auth', 'oauth']);
        });
    }
};
