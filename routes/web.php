<?php

use App\Http\Controllers\Bot\BotController;
use App\Http\Controllers\Docs\DocumentationController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Portfolio\PortfolioController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Services\ServiceController;
use Illuminate\Support\Facades\Route;

/*
| Pages publiques. Chaque rubrique (portfolio, docs, bot, projets, services)
| s'ajoute ici au fil de la phase 4 ; le menu suit automatiquement.
*/
Route::get('/', HomeController::class)->name('home');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Fichiers privés : droits vérifiés par le contrôleur (404 si refusé).
Route::get('fichiers/{media}/{name?}', FileController::class)->whereNumber('media')->name('files.show');

Route::prefix('portfolio')->name('portfolio.')->controller(PortfolioController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('missions/{mission}', 'mission')->name('missions.show');
    Route::get('experiences/{experience}', 'experience')->name('experiences.show');
    // Pages libres du portfolio (ex. /portfolio/bts-sio), déclarées en dernier.
    Route::get('{slug}', 'page')->where('slug', '[a-z0-9-]+')->name('pages.show');
});

Route::prefix('docs')->name('docs.')->controller(DocumentationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{category}', 'category')->where('category', '[a-z0-9-]+')->name('category');
    Route::get('{category}/{slug}', 'show')->where(['category' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+'])->name('show');
});

Route::prefix('bot')->name('bot.')->controller(BotController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('commandes', 'commands')->name('commands');
    Route::get('evolutions', 'releases')->name('releases');
});

Route::prefix('projets')->name('projects.')->controller(ProjectController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{project}', 'show')->name('show');
});

Route::prefix('services')->name('services.')->controller(ServiceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{service}', 'show')->name('show');
});

require __DIR__.'/space.php';
require __DIR__.'/settings.php';
