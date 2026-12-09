<?php

use App\Enums\NavigationLocation;
use App\Http\Controllers\Admin\ArtworkController;
use App\Http\Controllers\Admin\ArtworkMediumController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\LibraryImageController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    Route::get('pages', [PageController::class, 'index'])->name('pages.index');
    Route::get('pages/create', [PageController::class, 'create'])->name('pages.create');
    Route::post('pages', [PageController::class, 'store'])->name('pages.store');
    Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
    Route::patch('pages/{page}/start-page', [PageController::class, 'makeStartPage'])->name('pages.make-start-page');

    // Header and footer menus, edited on the dashboard.
    Route::put('navigation/{location}', [NavigationController::class, 'update'])
        ->whereIn('location', array_column(NavigationLocation::cases(), 'value'))
        ->name('navigation.update');

    // Artworks of a gallery page; scoped bindings ensure {artwork} belongs to {page}.
    Route::scopeBindings()->controller(ArtworkController::class)->group(function () {
        Route::get('pages/{page}/artworks', 'index')->name('pages.artworks.index');
        Route::get('pages/{page}/artworks/create', 'create')->name('pages.artworks.create');
        Route::post('pages/{page}/artworks', 'store')->name('pages.artworks.store');
        Route::get('pages/{page}/artworks/{artwork}/edit', 'edit')->name('pages.artworks.edit');
        Route::put('pages/{page}/artworks/{artwork}', 'update')->name('pages.artworks.update');
        Route::delete('pages/{page}/artworks/{artwork}', 'destroy')->name('pages.artworks.destroy');
    });

    // Posts of a blog page; scoped bindings ensure {post} belongs to {page}.
    Route::scopeBindings()->controller(PostController::class)->group(function () {
        Route::get('pages/{page}/posts', 'index')->name('pages.posts.index');
        Route::get('pages/{page}/posts/create', 'create')->name('pages.posts.create');
        Route::post('pages/{page}/posts', 'store')->name('pages.posts.store');
        Route::get('pages/{page}/posts/{post}/edit', 'edit')->name('pages.posts.edit');
        Route::put('pages/{page}/posts/{post}', 'update')->name('pages.posts.update');
        Route::delete('pages/{page}/posts/{post}', 'destroy')->name('pages.posts.destroy');
    });

    // Shared media library; the picker and upload endpoints serve the rich-text editor.
    Route::controller(LibraryImageController::class)->group(function () {
        Route::get('library-images', 'index')->name('library-images.index');
        Route::get('library-images/picker', 'picker')->name('library-images.picker');
        Route::post('library-images', 'store')->name('library-images.store');
        Route::delete('library-images/{libraryImage}', 'destroy')->name('library-images.destroy');
    });

    // Gallery filter options.
    $filterOptionControllers = [
        'categories' => CategoryController::class,
        'artwork-mediums' => ArtworkMediumController::class,
    ];

    foreach ($filterOptionControllers as $routePrefix => $filterOptionController) {
        Route::controller($filterOptionController)->prefix($routePrefix)->name($routePrefix.'.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{filterOption}/edit', 'edit')->name('edit')->whereNumber('filterOption');
            Route::put('{filterOption}', 'update')->name('update')->whereNumber('filterOption');
            Route::delete('{filterOption}', 'destroy')->name('destroy')->whereNumber('filterOption');
        });
    }
});
