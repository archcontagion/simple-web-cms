<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the page type and convert title/body to JSON translations ({"en": "..."}).
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('type')->default('standard')->after('slug');
            $table->text('title')->change();
            $table->longText('body')->nullable()->change();
        });

        $primaryLocale = config('app.fallback_locale', 'en');

        DB::table('pages')->orderBy('id')->each(function (object $pageRow) use ($primaryLocale) {
            DB::table('pages')->where('id', $pageRow->id)->update([
                'title' => json_encode([$primaryLocale => $pageRow->title]),
                'body' => json_encode([$primaryLocale => $pageRow->body ?? '']),
            ]);
        });
    }

    /**
     * Keep only the primary language when rolling back.
     */
    public function down(): void
    {
        $primaryLocale = config('app.fallback_locale', 'en');

        DB::table('pages')->orderBy('id')->each(function (object $pageRow) use ($primaryLocale) {
            $titleTranslations = json_decode((string) $pageRow->title, true) ?: [];
            $bodyTranslations = json_decode((string) $pageRow->body, true) ?: [];

            DB::table('pages')->where('id', $pageRow->id)->update([
                'title' => mb_substr((string) ($titleTranslations[$primaryLocale] ?? reset($titleTranslations) ?: ''), 0, 255),
                'body' => (string) ($bodyTranslations[$primaryLocale] ?? reset($bodyTranslations) ?: ''),
            ]);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->string('title')->change();
            $table->longText('body')->nullable(false)->change();
        });
    }
};
