<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Usage tracking for B2B API billing and analytics.
     */
    public function up(): void
    {
        Schema::create('api_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();

            // Request details
            $table->string('endpoint');
            $table->string('resource_type', 50); // 'brand' or 'creator'
            $table->string('resource_slug')->nullable();

            // Response metrics
            $table->integer('response_code');
            $table->integer('response_time_ms');

            // Billing
            $table->decimal('cost', 8, 4)->default(0);

            $table->timestamp('created_at')->useCurrent();

            $table->index(['api_client_id', 'created_at']);
            $table->index('endpoint');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
    }
};
