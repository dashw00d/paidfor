<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('video_comments', function (Blueprint $table) {
            $table->id();
            $table->string('video_id', 11);

            // Comment metadata
            $table->string('comment_id')->unique(); // YouTube comment ID for deduplication
            $table->string('author_name');
            $table->string('author_channel_id')->nullable();
            $table->text('text');
            $table->integer('like_count')->default(0);
            $table->integer('reply_count')->default(0);
            $table->dateTime('published_at')->nullable();

            // Forensic flags - simple regex detection
            $table->boolean('contains_scam_warning')->default(false);
            $table->boolean('contains_sponsor_mention')->default(false);

            $table->timestamps();

            $table->foreign('video_id')->references('id')->on('videos')->cascadeOnDelete();
            $table->index(['video_id', 'like_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_comments');
    }
};
