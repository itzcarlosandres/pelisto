<?php

use App\Http\Controllers\AccountAuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CinecalidadApiController;
use App\Http\Controllers\Admin\MejortorrentApiController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContentRequestController;
use App\Http\Controllers\DeviceLinkController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\MediaRatingController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\NowPaymentsWebhookController;
use App\Http\Controllers\SavedTitleController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\TorrentController;
use App\Http\Middleware\PrivateAccountResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', PrivateAccountResponse::class])->group(function (): void {
    Route::get('/acceder', [AccountAuthController::class, 'login'])->name('login');
    Route::post('/acceder', [AccountAuthController::class, 'authenticate'])->middleware('throttle:account-login');
    Route::get('/registro', [AccountAuthController::class, 'register'])->name('register');
    Route::post('/registro', [AccountAuthController::class, 'store'])->middleware('throttle:account-register');
    Route::get('/recuperar-contrasena', [AccountAuthController::class, 'forgot'])->name('password.request');
    Route::post('/recuperar-contrasena', [AccountAuthController::class, 'sendReset'])->middleware('throttle:account-reset')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [AccountAuthController::class, 'reset'])->name('password.reset');
    Route::post('/restablecer-contrasena', [AccountAuthController::class, 'updatePassword'])->middleware('throttle:account-reset')->name('password.update');
});
Route::middleware(['auth', PrivateAccountResponse::class])->group(function (): void {
    Route::post('/salir', [AccountAuthController::class, 'logout'])->name('logout');
    Route::get('/vincular', [DeviceLinkController::class, 'show'])->name('device.link');
    Route::post('/vincular/aprobar', [DeviceLinkController::class, 'approve'])->middleware('throttle:account-save')->name('device.link.approve');
    Route::post('/vincular/rechazar', [DeviceLinkController::class, 'decline'])->middleware('throttle:account-save')->name('device.link.decline');
    Route::prefix('mi-cuenta')->name('account.')->group(function (): void {
        Route::get('/', [AccountController::class, 'saved'])->name('list');
        Route::get('/dispositivos', [DeviceLinkController::class, 'devices'])->name('devices');
        Route::delete('/dispositivos/{device}', [DeviceLinkController::class, 'revokeDevice'])->name('devices.destroy');
        Route::post('/avatar', [AccountController::class, 'updateAvatar'])->middleware('throttle:account-save')->name('avatar');
        Route::get('/comentarios', [AccountController::class, 'comments'])->name('comments');
        Route::get('/pedidos', [AccountController::class, 'requests'])->name('requests');
        Route::get('/membresia', [AccountController::class, 'membership'])->name('membership');
        Route::post('/membresia/canjear', [AccountController::class, 'redeemMembership'])->middleware('throttle:account-membership')->name('membership.redeem');
        Route::post('/membresia/pagos', [AccountController::class, 'storeMembershipPayment'])->middleware('throttle:account-membership')->name('membership.payment.store');
        Route::post('/membresia/nowpayments', [AccountController::class, 'startNowPaymentsCheckout'])->middleware('throttle:account-membership')->name('membership.nowpayments');
        Route::get('/recomendaciones', [AccountController::class, 'recommendations'])->name('recommendations');
        Route::patch('/recomendaciones/preferencias', [AccountController::class, 'updateRecommendationPreferences'])->name('recommendations.preferences');
        Route::delete('/recomendaciones/historial', [AccountController::class, 'destroyRecommendationHistory'])->name('recommendations.history.destroy');
        Route::get('/pedidos/nuevo', [ContentRequestController::class, 'create'])->name('requests.create');
        Route::get('/pedidos/buscar', [ContentRequestController::class, 'search'])->middleware('throttle:account-search')->name('requests.search');
        Route::post('/pedidos', [ContentRequestController::class, 'store'])->middleware('throttle:account-request')->name('requests.store');
        Route::post('/lista/{type}/{media}', [SavedTitleController::class, 'store'])->whereIn('type', ['movie', 'series'])->whereNumber('media')->middleware('throttle:account-save')->name('saved.store');
        Route::delete('/lista/{type}/{media}', [SavedTitleController::class, 'destroy'])->whereIn('type', ['movie', 'series'])->whereNumber('media')->middleware('throttle:account-save')->name('saved.destroy');
        Route::post('/comentarios/{type}/{media}', [CommentController::class, 'store'])->whereIn('type', ['movie', 'series'])->whereNumber('media')->middleware('throttle:account-comment')->name('comments.store');
        Route::post('/valoraciones/{type}/{media}', [MediaRatingController::class, 'store'])->whereIn('type', ['movie', 'series'])->whereNumber('media')->middleware('throttle:account-rating')->name('ratings.store');
    });
});

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/manifest.webmanifest', [SeoController::class, 'manifest'])->name('seo.manifest');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/sitemaps/{section}.xml', [SeoController::class, 'contentSitemap'])
    ->whereIn('section', ['pages', 'movies', 'series', 'seasons', 'episodes'])
    ->name('seo.sitemap.content');

Route::get('/', [HomeController::class, 'entry'])->name('home');
Route::get('/descubrir', [HomeController::class, 'index'])->name('discover');
Route::get('/proximos-estrenos', [HomeController::class, 'upcoming'])->name('upcoming.index');
Route::get('/bienvenida', [HomeController::class, 'welcome'])->name('welcome.preview');
Route::get('/buscar', [HomeController::class, 'search'])->middleware('throttle:public-search')->name('search.ajax');
Route::get('/membresia', [MembershipController::class, 'index'])->name('membership.index');
Route::get('/launcher', [HomeController::class, 'launcher'])->name('launcher.index');

Route::get('/peliculas', [MovieController::class, 'index'])->name('movies.index');
Route::get('/pelicula/{movie:slug}', [MovieController::class, 'show'])->name('movie.show');
Route::get('/colecciones', [FranchiseController::class, 'index'])->name('collections.index');
Route::get('/colecciones/{franchise:slug}', [FranchiseController::class, 'show'])->name('collections.show');

Route::get('/series', [SeriesController::class, 'index'])->name('series.index');
Route::get('/documentales', [SeriesController::class, 'documentales'])->name('documentales.index');
Route::get('/serie/{series:slug}', [SeriesController::class, 'show'])->name('series.show');
Route::get('/serie/{series:slug}/temporada/{season:season_number}', [SeriesController::class, 'season'])
    ->scopeBindings()
    ->name('series.seasons.show');
Route::get('/serie/{series:slug}/temporada/{season:season_number}/capitulo/{episode:episode_number}', [SeriesController::class, 'episode'])
    ->scopeBindings()
    ->name('series.episodes.show');
Route::get('/serie/torrent/{torrent}/download', [SeriesController::class, 'downloadTorrent'])->middleware('membership:torrent_downloads')->name('series.torrent.download');

Route::get('/descargas/pelicula/{movie:slug}', [DownloadController::class, 'movie'])->name('downloads.movie');
Route::get('/descargas/serie/{series:slug}', [DownloadController::class, 'series'])->name('downloads.series');
Route::get('/descargas/enlace/{torrent}/archivo', [DownloadController::class, 'file'])->middleware('membership:torrent_downloads')->name('downloads.file');

Route::post('/torrents/{torrent}/track', [TorrentController::class, 'track'])->middleware('throttle:torrent-track')->name('torrents.track');
Route::post('/torrents/{torrent}/report', [TorrentController::class, 'report'])->middleware('throttle:torrent-report')->name('torrents.report');
Route::post('/webhooks/nowpayments', NowPaymentsWebhookController::class)->name('webhooks.nowpayments');

Route::middleware(['auth', 'admin', 'throttle:admin-scraper'])->prefix('admin/api/mejortorrent')->name('admin.api.mejortorrent.')->group(function (): void {
    Route::get('/movies', [MejortorrentApiController::class, 'getMovies'])->name('movies');
    Route::get('/series', [MejortorrentApiController::class, 'getSeries'])->name('series');
    Route::get('/documentales', [MejortorrentApiController::class, 'getDocumentales'])->name('documentales');
    Route::post('/import-movie', [MejortorrentApiController::class, 'importMovie'])->name('import-movie');
    Route::post('/import-series', [MejortorrentApiController::class, 'importSeries'])->name('import-series');
    Route::post('/sync-movies', [MejortorrentApiController::class, 'syncMovies'])->name('sync-movies');
    Route::post('/sync-series', [MejortorrentApiController::class, 'syncSeries'])->name('sync-series');
    Route::post('/scan-incomplete-series', [MejortorrentApiController::class, 'scanIncompleteSeries'])->name('scan-incomplete-series');
    Route::get('/import-status/{id}', [MejortorrentApiController::class, 'importStatus'])->name('import-status');
    Route::get('/imports', [MejortorrentApiController::class, 'recentImports'])->name('imports.recent');
    Route::delete('/imports/completed', [MejortorrentApiController::class, 'clearCompletedImports'])->name('imports.clear-completed');
    Route::post('/test-connection', [MejortorrentApiController::class, 'testConnection'])->name('test-connection');
    Route::get('/settings', [MejortorrentApiController::class, 'getSettings'])->name('settings');
    Route::post('/settings', [MejortorrentApiController::class, 'saveSettings'])->name('settings.save');
});

Route::middleware(['auth', 'admin', 'throttle:admin-scraper'])->prefix('admin/api/cinecalidad')->name('admin.api.cinecalidad.')->group(function () {
    Route::get('/movies', [CinecalidadApiController::class, 'getMovies'])->name('movies');
    Route::post('/import-movie', [CinecalidadApiController::class, 'importMovie'])->name('import-movie');
});

Route::middleware(['installer'])->prefix('instalar')->name('install.')->group(function (): void {
    Route::get('/', [InstallController::class, 'show'])->name('index');
    Route::post('/', [InstallController::class, 'store'])->middleware('throttle:installer')->name('store');
});
