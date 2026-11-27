<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/pages.php';

/*
 * Root-level CMS pages — registered last so app/auth routes win.
 * Each page is served at /{slug} with a unique slug.
 */
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin$|dashboard$|login$|logout$|register$|settings$|user$|email$|passkeys$|up$|livewire$).+')
    ->name('pages.show');
