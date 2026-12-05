<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-managed blocked domains. The client blocks matching foreground
     * browser domains during an active student session.
     */
    public function up(): void
    {
        Schema::create('blocked_domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 255)->unique();
            $table->boolean('is_enabled')->default(true);
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['is_enabled', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_domains');
    }
};
