<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The "Financial Ledger" - tracks affiliate receipts for forensic analysis.
     * Handles both "Direct Codes" (RYAN20) and "Hidden Links" (bit.ly/3xY).
     */
    public function up(): void
    {
        Schema::create('affiliate_links', function (Blueprint $table) {
            $table->id();
            $table->string('video_id', 11);
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();

            // The "Receipt" Details
            $table->text('raw_text'); // Full context line: "Use code RYAN for 20% off at nordvpn.com/ryan"
            $table->string('url', 2048); // Full extracted URL
            $table->string('domain')->index(); // "nordvpn.com"
            $table->string('path')->nullable(); // "/ryan" or "/offer/ryan"
            $table->string('discount_code')->nullable()->index(); // "RYAN20" extracted from text
            $table->string('discount_info')->nullable(); // "20% off", "$50 off", "3 months free"
            $table->string('utm_source')->nullable(); // Track marketing campaigns
            $table->string('utm_campaign')->nullable();

            // Forensic Flags
            $table->boolean('is_hidden_redirect')->default(false); // True for bit.ly, amzn.to, etc.
            $table->string('resolved_domain')->nullable(); // Where bit.ly actually points to
            $table->unsignedSmallInteger('link_position_index')->default(0); // 1st link (high value) vs 50th (low value)

            $table->timestamps();

            $table->foreign('video_id')->references('id')->on('videos')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_links');
    }
};
