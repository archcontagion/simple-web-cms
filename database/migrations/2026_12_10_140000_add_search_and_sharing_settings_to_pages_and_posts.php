<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional overrides for search results and link previews (see
     * App\Models\Concerns\HasSearchAndSharingSettings). Empty values fall back to what
     * the page or post generates automatically.
     */
    public function up(): void
    {
        foreach (['pages', 'posts'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->json('seo_title')->nullable()->after('body');
                $table->json('meta_description')->nullable()->after('seo_title');
                $table->foreignId('share_image_id')->nullable()->after('meta_description')->constrained('library_images')->nullOnDelete();
                $table->boolean('noindex')->default(false)->after('share_image_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'posts'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->dropConstrainedForeignId('share_image_id');
                $table->dropColumn(['seo_title', 'meta_description', 'noindex']);
            });
        }
    }
};
