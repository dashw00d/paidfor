<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * B2B API clients for paid access to competitor intel and brand safety APIs.
     */
    public function up(): void
    {
        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('api_key', 64)->unique(); // sk_live_xxx
            $table->string('api_secret')->nullable(); // Hashed secret for additional auth

            // Tier and pricing
            $table->enum('tier', ['free', 'starter', 'pro', 'enterprise'])->default('free');
            $table->decimal('balance', 10, 2)->default(0); // Prepaid balance
            $table->decimal('price_per_lookup', 6, 4)->default(0.01); // $0.01 - $0.10

            // Rate limiting
            $table->integer('rate_limit_per_minute')->default(60);
            $table->integer('monthly_quota')->default(1000);
            $table->integer('monthly_usage')->default(0);

            // Access control
            $table->json('allowed_endpoints')->nullable(); // ['competitor-intel', 'brand-safety']
            $table->boolean('is_active')->default(true);

            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index('api_key');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};
