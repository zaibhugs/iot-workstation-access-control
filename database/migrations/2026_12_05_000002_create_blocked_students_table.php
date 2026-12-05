<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Students or RFID cards blocked from signing into workstations.
     */
    public function up(): void
    {
        Schema::create('blocked_students', function (Blueprint $table) {
            $table->id();
            $table->string('student_number', 100)->nullable()->index();
            $table->string('rfid_uid', 100)->nullable()->index();
            $table->string('student_name', 150)->nullable();
            $table->string('reason', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_students');
    }
};
