<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the live (public) version last changed (see App\Models\Concerns\HasPendingChanges).
     * Unlike updated_at it stays put when unpublished edits are saved or discarded, so the
     * sitemap's lastmod only moves when visitors can actually see a change.
     */
    public function up(): void
    {
        foreach (['pages', 'posts', 'artworks', 'videos'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->timestamp('content_changed_at')->nullable()->after('pending_changes');
            });

            // Best available guess for existing content.
            DB::table($contentTable)->update(['content_changed_at' => DB::raw('updated_at')]);
        }
    }

    public function down(): void
    {
        foreach (['pages', 'posts', 'artworks', 'videos'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->dropColumn('content_changed_at');
            });
        }
    }
};
