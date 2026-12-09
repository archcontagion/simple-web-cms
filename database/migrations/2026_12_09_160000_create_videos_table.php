<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Videos of video gallery pages. Title and thumbnail are fetched from the platform when
     * a video is added; the thumbnail is stored locally by medialibrary.
     */
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('platform');
            $table->string('platform_video_id');
            // Unlisted Vimeo videos can only be played with their private hash.
            $table->string('platform_private_hash')->nullable();
            $table->string('url', 2048);
            $table->json('title');
            $table->json('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->json('pending_changes')->nullable();
            $table->timestamps();

            $table->index(['page_id', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
