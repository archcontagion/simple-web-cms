<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Titled sections of a video gallery page. Videos without a group are shown first,
     * without a heading; deleting a group keeps its videos (they become ungrouped).
     */
    public function up(): void
    {
        Schema::create('video_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->json('title');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreignId('video_group_id')->nullable()->after('page_id')->constrained('video_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_group_id');
        });

        Schema::dropIfExists('video_groups');
    }
};
