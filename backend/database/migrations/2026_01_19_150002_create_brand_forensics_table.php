<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_forensics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->unique()->constrained()->cascadeOnDelete();

            // Network Analysis ("Bad Crowd")
            $table->tinyInteger('ecosystem_risk_score')->unsigned()->default(0);
            $table->integer('risky_cosponsor_count')->default(0);
            $table->json('risky_cosponsor_brands')->nullable();
            $table->integer('total_cosponsor_count')->default(0);

            // Discount Forensics ("Desperation Index")
            $table->decimal('avg_discount_percentage', 5, 2)->nullable();
            $table->decimal('max_discount_percentage', 5, 2)->nullable();
            $table->tinyInteger('discount_aggressiveness_score')->unsigned()->default(0);
            $table->integer('fomo_keyword_count')->default(0);
            $table->json('fomo_keywords_found')->nullable();

            // Aggregated Domain Risk
            $table->tinyInteger('avg_domain_risk_score')->unsigned()->default(0);
            $table->integer('high_risk_domain_count')->default(0);

            // Overall
            $table->tinyInteger('dossier_completeness')->unsigned()->default(0);
            $table->tinyInteger('overall_forensic_risk')->unsigned()->default(0);
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->index('overall_forensic_risk');
            $table->index('ecosystem_risk_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_forensics');
    }
};
