<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-editable browser detection rules. Each rule maps one or more
     * process names to a browser family (e.g. msedge -> Chromium) so renamed
     * browsers are handled by data instead of hardcoded checks.
     */
    public function up(): void
    {
        Schema::create('browser_detection_rules', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 50);
            $table->string('family', 20)->default('chromium');
            $table->string('process_names', 1000);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_enabled', 'sort_order']);
        });

        // Seed the known default browsers so the settings page starts useful.
        DB::table('browser_detection_rules')->insert([
            [
                'display_name' => 'Edge',
                'family' => 'chromium',
                'process_names' => 'msedge',
                'is_enabled' => true,
                'sort_order' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'display_name' => 'Chrome',
                'family' => 'chromium',
                'process_names' => 'chrome',
                'is_enabled' => true,
                'sort_order' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('browser_detection_rules');
    }
};
