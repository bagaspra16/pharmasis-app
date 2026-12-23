<?php

use App\Http\Controllers\BotChallengeController;
use App\Http\Controllers\DrugController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\MediCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DrugController::class , 'home'])->name('home');
Route::redirect('/id', '/')->name('social.home');
Route::get('/search', [DrugController::class , 'searchPage'])->name('drugs.search');
Route::get('/drugs/{id}', [DrugController::class , 'show'])->name('drugs.show');
Route::get('/drugs/fda/{slug}', [DrugController::class , 'showFda'])->name('drugs.show_fda');
Route::get('/interactions', [DrugController::class , 'interactionPage'])->name('interactions.index');

// ── Browser check ────────────────────────────────────────────────────────────
Route::post('/bot/verify', [BotChallengeController::class, 'verify'])->name('bot.verify');
// Risk check receives no symptoms or patient context. The middleware remains authoritative.
Route::post('/bot/preflight', fn () => response()->noContent()->header('Cache-Control', 'no-store'))->name('bot.preflight');




// ── CSRF token refresh (keeps long-lived tabs working without disabling CSRF) ─
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()], 200, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        'Pragma' => 'no-cache',
    ]);
})->middleware('throttle:60,1,csrf')->name('csrf.token');

// ── Nearby healthcare facilities ──────────────────────────────────────────────
Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
Route::post('/facilities/locate', [FacilityController::class, 'locate'])->middleware('throttle:30,1,facilities')->name('facilities.locate');
Route::post('/facilities/geocode', [FacilityController::class, 'geocode'])->middleware('throttle:20,1,geocode')->name('facilities.geocode');
Route::post('/facilities/search', [FacilityController::class, 'search'])->middleware('throttle:30,1,facilities')->name('facilities.search');
Route::post('/facilities/photos', [FacilityController::class, 'photos'])->middleware('throttle:30,1,facilities')->name('facilities.photos');

// ── MediCheck AI ─────────────────────────────────────────────────────────────
Route::post('/medicheck/route', [MediCheckController::class, 'route'])->name('medicheck.route');
Route::post('/medicheck/analyze', [MediCheckController::class, 'analyze'])->name('medicheck.analyze');
Route::post('/medicheck/transcribe', [MediCheckController::class, 'transcribe'])->name('medicheck.transcribe');
Route::post('/medicheck/screen', [MediCheckController::class, 'screen'])->name('medicheck.screen');
Route::post('/medicheck/next', [MediCheckController::class, 'next'])->name('medicheck.next');
Route::post('/medicheck/conclude', [MediCheckController::class, 'conclude'])->name('medicheck.conclude');
Route::get('/medicheck/history', [MediCheckController::class, 'history'])->name('medicheck.history');
Route::get('/medicheck/history/{id}', [MediCheckController::class, 'historyItem'])->name('medicheck.history.item');

// ── i18n Static Asset Fallback Route ─────────────────────────────────────────
Route::get('/js/pharmasis-i18n.js', function () {
    $paths = [
        public_path('js/pharmasis-i18n.js'),
        base_path('public/js/pharmasis-i18n.js'),
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            return response(file_get_contents($path), 200, [
                'Content-Type' => 'application/javascript; charset=utf-8',
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }
    abort(404);
});

// Note: The insecure /sync-env HTTP route with a static token has been removed.
// Manage secrets and environment variables via server configuration or a secret manager.