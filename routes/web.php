<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ImageController;

// Openbare pagina's zonder sessie: geen cookies en geen databaseverkeer per bezoeker.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/', function () {
        return view('welcome');
    })->name('home');

    Route::redirect('/home', '/', 301);

    Route::get('/voorbeeldcollectie', function () {
        return view('example-collection');
    })->name('example.collection');

    Route::get('/sitemap.xml', function () {
        return response()->view('sitemap')->header('Content-Type', 'application/xml');
    })->name('sitemap');

    Route::get('/robots.txt', function () {
        return response("User-agent: *\nDisallow: /dashboard\nDisallow: /pages\nDisallow: /images\nDisallow: /profile\nDisallow: /media\nDisallow: /page/\nSitemap: " . route('sitemap') . "\n", 200, ['Content-Type' => 'text/plain']);
    });
});

Route::get('/dashboard', [PageController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

//Template routes
Route::get('/page/{pageid}', [TemplateController::class, 'show'])->name('template.show');

Route::post('/page/{pageId}/verify', [TemplateController::class, 'verifyPassword'])
    ->middleware('throttle:5,1')
    ->name('template.verify');

Route::get('/media/{product}', [ImageController::class, 'serve'])->name('media.show');
Route::get('/media/{product}/thumb', [ImageController::class, 'serveThumbnail'])->name('media.thumb');

Route::middleware('auth')->group(function () {
    // Page management routes
    Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');
    Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
    Route::get('/pages/{page}/share', [PageController::class, 'share'])->name('pages.share');
    Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
    Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    // Image management routes
    Route::get('/images/page/{page}', [ImageController::class, 'folder'])->name('images.page');
    Route::post('/images', [ImageController::class, 'store'])->name('images.store');
    Route::post('/images/bulkDelete', [ImageController::class, 'bulkDelete'])->name('images.bulkDelete');

    // Oude adressen van het fotobeheer, voor bladwijzers.
    Route::get('/images', fn () => to_route('dashboard'));
    Route::get('/images/create', fn () => to_route('dashboard'));
    Route::get('/images/page/{page}/create', fn (string $page) => to_route('images.page', $page));
});

require __DIR__ . '/auth.php';
