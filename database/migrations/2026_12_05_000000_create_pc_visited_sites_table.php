<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * In-session website domains reported by the desktop client.
     * Only the domain is stored, never full URLs or query strings.
     */
    public function up(): void
    {
        Schema::create('pc_visited_sites', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->nullable()->index();
            $table->string('rfid_uid', 100)->nullable();
            $table->string('domain', 255);
            $table->string('browser', 50)->nullable();
            $table->unsignedInteger('seconds');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['domain', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_visited_sites');
    }
};
