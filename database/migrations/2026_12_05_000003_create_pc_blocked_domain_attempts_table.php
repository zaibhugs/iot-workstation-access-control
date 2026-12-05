<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pc_blocked_domain_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->index();
            $table->string('rfid_uid', 100)->nullable();
            $table->string('domain', 255)->index();
            $table->string('browser', 50)->nullable();
            $table->string('action', 30)->default('detected');
            $table->dateTime('occurred_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_blocked_domain_attempts');
    }
};
