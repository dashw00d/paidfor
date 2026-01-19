<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_intel', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 255)->unique();
            $table->string('registrar', 255)->nullable();
            $table->date('creation_date')->nullable();
            $table->integer('domain_age_days')->nullable();
            $table->boolean('is_privacy_protected')->default(false);
            $table->boolean('is_new_domain')->default(false);
            $table->string('hosting_provider', 255)->nullable();
            $table->string('server_country', 2)->nullable();
            $table->boolean('is_offshore_hosted')->default(false);
            $table->tinyInteger('domain_risk_score')->unsigned()->default(0);
            $table->json('risk_flags')->nullable();
            $table->timestamp('whois_fetched_at')->nullable();
            $table->timestamps();

            $table->index('domain_risk_score');
            $table->index('is_new_domain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_intel');
    }
};
