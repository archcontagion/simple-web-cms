<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved but unpublished edits of published content (see App\Models\Concerns\HasPendingChanges),
     * and unpublished versions of the header and footer navigation.
     */
    public function up(): void
    {
        foreach (['pages', 'posts', 'artworks'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->json('pending_changes')->nullable()->after('published_at');
            });
        }

        Schema::create('navigation_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('location')->unique();
            // The menu in the dashboard editor's format (App\Support\NavigationMenu::editorItems()).
            $table->json('items');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_drafts');

        foreach (['pages', 'posts', 'artworks'] as $contentTable) {
            Schema::table($contentTable, function (Blueprint $table) {
                $table->dropColumn('pending_changes');
            });
        }
    }
};
