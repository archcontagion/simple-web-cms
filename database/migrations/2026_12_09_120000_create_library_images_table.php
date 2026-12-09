<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Images of the shared media library, insertable into any rich-text field.
     * The files themselves are stored by medialibrary (media table).
     */
    public function up(): void
    {
        Schema::create('library_images', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_images');
    }
};
