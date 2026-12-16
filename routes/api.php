<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DownloadController;
use App\Http\Controllers\Api\V1\LibraryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    Route::get('/home', [CatalogController::class, 'home'])->name('home');
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('/releases/latest', [CatalogController::class, 'latestReleases'])->name('releases.latest');
    Route::get('/launcher/version', [CatalogController::class, 'launcherVersion'])->name('launcher.version');
    Route::get('/movies/{slug}', [CatalogController::class, 'movie'])->name('movies.show');
    Route::get('/series/{slug}', [CatalogController::class, 'series'])->name('series.show');
    Route::get('/torrents/{torrent}/file', [DownloadController::class, 'file'])
        ->middleware('signed')
        ->name('torrents.file');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::post('/torrents/{torrent}/consume', [DownloadController::class, 'consume'])->name('torrents.consume');

        Route::get('/account/library', [LibraryController::class, 'index'])->name('library.index');
        Route::post('/account/library/{type}/{mediaId}', [LibraryController::class, 'store'])->name('library.store');
        Route::delete('/account/library/{type}/{mediaId}', [LibraryController::class, 'destroy'])->name('library.destroy');

        Route::get('/account/requests', [LibraryController::class, 'requests'])->name('requests.index');
        Route::get('/account/requests/search', [LibraryController::class, 'searchRequests'])->name('requests.search');
        Route::post('/account/requests', [LibraryController::class, 'storeRequest'])->name('requests.store');
    });
});
