<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeviceAuthController;
use App\Http\Controllers\Api\V1\DownloadController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\NetworkSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/launcher/device-codes', [DeviceAuthController::class, 'storeCode'])
        ->middleware('throttle:30,1')
        ->name('launcher.device-codes.store');
    Route::post('/launcher/device-codes/poll', [DeviceAuthController::class, 'poll'])
        ->middleware('throttle:60,1')
        ->name('launcher.device-codes.poll');
    Route::post('/launcher/heartbeat', [DeviceAuthController::class, 'heartbeat'])
        ->middleware('throttle:60,1')
        ->name('launcher.heartbeat');

    Route::get('/home', [CatalogController::class, 'home'])->name('home');
    Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('/upcoming', [CatalogController::class, 'upcoming'])->name('upcoming');
    Route::get('/releases/latest', [CatalogController::class, 'latestReleases'])->name('releases.latest');
    Route::get('/launcher/version', [CatalogController::class, 'launcherVersion'])->name('launcher.version');
    Route::get('/movies/{slug}', [CatalogController::class, 'movie'])->name('movies.show');
    Route::get('/series/{slug}', [CatalogController::class, 'series'])->name('series.show');
    Route::get('/torrents/{torrent}/file', [DownloadController::class, 'file'])
        ->middleware('signed')
        ->name('torrents.file');

    Route::prefix('network')->name('network.')->group(function (): void {
        Route::get('/ping', [NetworkSyncController::class, 'ping'])->name('ping');
        Route::get('/feed', [NetworkSyncController::class, 'feed'])->name('feed');
        Route::get('/torrents/{torrent}/file', [NetworkSyncController::class, 'torrentFile'])->name('torrent-file');
        Route::post('/webhook', [NetworkSyncController::class, 'webhook'])
            ->middleware('throttle:30,1')
            ->name('webhook');
    });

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
        Route::get('/account/devices', [DeviceAuthController::class, 'index'])->name('devices.index');
        Route::delete('/account/devices/{device}', [DeviceAuthController::class, 'destroy'])->name('devices.destroy');
    });
});
