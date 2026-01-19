<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Health monitoring for scraper infrastructure.
     */
    public function up(): void
    {
        Schema::create('scraper_health', function (Blueprint $table) {
            $table->id();
            $table->string('check_type', 50); // 'canary', 'yt-dlp-version'
            $table->boolean('is_healthy')->default(true);
            $table->string('status_message')->nullable();
            $table->json('metadata')->nullable(); // Version info, error details
            $table->timestamp('checked_at')->useCurrent();

            $table->index(['check_type', 'checked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scraper_health');
    }
};
