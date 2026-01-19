<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_website_intel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('homepage_url', 2048)->nullable();
            $table->string('platform_detected', 50)->nullable();
            $table->boolean('is_dropshipper')->default(false);
            $table->boolean('has_broken_social_links')->default(false);
            $table->json('social_links_checked')->nullable();
            $table->tinyInteger('website_risk_score')->unsigned()->default(0);
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();

            $table->index('platform_detected');
            $table->index('website_risk_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_website_intel');
    }
};
