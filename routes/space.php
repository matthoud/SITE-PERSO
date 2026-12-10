<?php

use App\Http\Controllers\Admin\Bot\BotCommandController;
use App\Http\Controllers\Admin\Bot\BotFeatureController;
use App\Http\Controllers\Admin\Bot\BotProfileController;
use App\Http\Controllers\Admin\Bot\BotReleaseController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DocumentationAttachmentController;
use App\Http\Controllers\Admin\DocumentationController;
use App\Http\Controllers\Admin\GithubController;
use App\Http\Controllers\Admin\HomeBlockController;
use App\Http\Controllers\Admin\MarkdownPreviewController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\Portfolio\DocumentController as PortfolioDocumentController;
use App\Http\Controllers\Admin\Portfolio\EducationController;
use App\Http\Controllers\Admin\Portfolio\ExperienceController;
use App\Http\Controllers\Admin\Portfolio\MissionController;
use App\Http\Controllers\Admin\Portfolio\OrganizationController;
use App\Http\Controllers\Admin\Portfolio\PageController;
use App\Http\Controllers\Admin\Portfolio\ProfileController;
use App\Http\Controllers\Admin\Portfolio\SkillController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectUpdateController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceIncidentController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Space\DashboardController;
use App\Http\Controllers\Space\NoteController;
use App\Http\Controllers\Space\PrivateDocumentationController;
use Illuminate\Support\Facades\Route;

/*
| Espace privé et administration : connexion et rôle administrateur exigés,
| vérifiés par le serveur sur chaque route de ce fichier.
*/
Route::middleware(['auth', 'admin', 'noindex'])->group(function () {
    Route::get('espace', DashboardController::class)->name('dashboard');
    Route::permanentRedirect('dashboard', '/espace');
    Route::get('espace/docs', PrivateDocumentationController::class)->name('space.docs');

    Route::controller(NoteController::class)->prefix('espace/notes')->name('space.notes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('nouvelle', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{note}', 'edit')->whereNumber('note')->name('edit');
        Route::put('{note}', 'update')->whereNumber('note')->name('update');
        Route::post('{note}/epingler', 'pin')->whereNumber('note')->name('pin');
        Route::delete('{note}', 'destroy')->whereNumber('note')->name('destroy');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::post('markdown/apercu', MarkdownPreviewController::class)->name('markdown.preview');

        Route::controller(HomeBlockController::class)->prefix('accueil')->name('home.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('ordre', 'reorder')->name('reorder');
            Route::put('{block}', 'update')->whereNumber('block')->name('update');
            Route::delete('{block}', 'destroy')->whereNumber('block')->name('destroy');
        });

        Route::controller(SiteSettingController::class)->prefix('parametres')->name('settings.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::controller(DocumentationController::class)->prefix('docs')->name('docs.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nouvelle', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{documentation:id}', 'edit')->name('edit');
            Route::put('{documentation:id}', 'update')->name('update');
            Route::delete('{documentation:id}', 'destroy')->name('destroy');
            Route::post('{documentation:id}/versions/{revision}', 'restoreRevision')->name('revisions.restore');
        });

        Route::controller(DocumentationAttachmentController::class)->prefix('docs/{documentation:id}/fichiers')->name('docs.attachments.')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::delete('{media}', 'destroy')->whereNumber('media')->name('destroy');
        });

        Route::controller(GithubController::class)->prefix('github')->name('github.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('synchroniser', 'sync')->middleware('throttle:6,1')->name('sync');
        });

        Route::controller(MediaController::class)->prefix('medias')->name('media.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{media}', 'update')->whereNumber('media')->name('update');
            Route::delete('{media}', 'destroy')->whereNumber('media')->name('destroy');
        });

        Route::controller(ProjectController::class)->prefix('projets')->name('projects.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nouveau', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{project:id}', 'edit')->name('edit');
            Route::put('{project:id}', 'update')->name('update');
            Route::delete('{project:id}', 'destroy')->name('destroy');
        });

        Route::controller(ProjectUpdateController::class)->prefix('projets/{project:id}/evolutions')->name('projects.updates.')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('{update}', 'update')->name('update');
            Route::delete('{update}', 'destroy')->name('destroy');
        });

        Route::controller(ServiceController::class)->prefix('services')->name('services.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('nouveau', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{service:id}', 'edit')->name('edit');
            Route::put('{service:id}', 'update')->name('update');
            Route::delete('{service:id}', 'destroy')->name('destroy');
            Route::post('{service:id}/verifier', 'check')->name('check');
        });

        Route::controller(ServiceIncidentController::class)->prefix('services/{service:id}/incidents')->name('services.incidents.')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('{incident}', 'update')->name('update');
            Route::post('{incident}/clore', 'close')->name('close');
            Route::delete('{incident}', 'destroy')->name('destroy');
        });

        Route::prefix('bot')->name('bot.')->group(function () {
            Route::get('/', [BotProfileController::class, 'edit'])->name('profile');
            Route::put('/', [BotProfileController::class, 'update'])->name('profile.update');

            Route::controller(BotFeatureController::class)->prefix('modules')->name('modules.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{feature}', 'update')->name('update');
                Route::delete('{feature}', 'destroy')->name('destroy');
            });

            Route::controller(BotCommandController::class)->prefix('commandes')->name('commands.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{command}', 'update')->name('update');
                Route::delete('{command}', 'destroy')->name('destroy');
            });

            Route::controller(BotReleaseController::class)->prefix('versions')->name('releases.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('nouvelle', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{release}', 'edit')->name('edit');
                Route::put('{release}', 'update')->name('update');
                Route::delete('{release}', 'destroy')->name('destroy');
            });
        });

        Route::prefix('portfolio')->name('portfolio.')->group(function () {
            Route::get('/', [ProfileController::class, 'edit'])->name('profile');
            Route::put('/', [ProfileController::class, 'update'])->name('profile.update');

            Route::controller(MissionController::class)->prefix('missions')->name('missions.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('nouvelle', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{mission:id}', 'edit')->name('edit');
                Route::put('{mission:id}', 'update')->name('update');
                Route::delete('{mission:id}', 'destroy')->name('destroy');
            });

            Route::controller(ExperienceController::class)->prefix('experiences')->name('experiences.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{experience:id}', 'update')->name('update');
                Route::delete('{experience:id}', 'destroy')->name('destroy');
            });

            Route::controller(EducationController::class)->prefix('formations')->name('educations.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{education}', 'update')->name('update');
                Route::delete('{education}', 'destroy')->name('destroy');
            });

            Route::controller(OrganizationController::class)->prefix('organismes')->name('organizations.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('organisations', 'store')->name('store');
                Route::put('organisations/{organization:id}', 'update')->name('update');
                Route::delete('organisations/{organization:id}', 'destroy')->name('destroy');
                Route::post('etablissements', 'storeInstitution')->name('institutions.store');
                Route::put('etablissements/{institution}', 'updateInstitution')->name('institutions.update');
                Route::delete('etablissements/{institution}', 'destroyInstitution')->name('institutions.destroy');
            });

            Route::controller(SkillController::class)->prefix('competences')->name('skills.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('categories', 'storeCategory')->name('categories.store');
                Route::put('categories/{category:id}', 'updateCategory')->name('categories.update');
                Route::delete('categories/{category:id}', 'destroyCategory')->name('categories.destroy');
                Route::post('/', 'store')->name('store');
                Route::put('{skill}', 'update')->name('update');
                Route::delete('{skill}', 'destroy')->name('destroy');
            });

            Route::controller(PageController::class)->prefix('pages')->name('pages.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('nouvelle', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{page}', 'edit')->whereNumber('page')->name('edit');
                Route::put('{page}', 'update')->whereNumber('page')->name('update');
                Route::delete('{page}', 'destroy')->whereNumber('page')->name('destroy');
            });

            // Envoi de fichier : la modification passe en POST (PHP ne lit pas un PUT multipart).
            Route::controller(PortfolioDocumentController::class)->prefix('documents')->name('documents.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('{document}', 'update')->whereNumber('document')->name('update');
                Route::delete('{document}', 'destroy')->whereNumber('document')->name('destroy');
            });
        });

        Route::controller(CategoryController::class)->prefix('categories/{scope}')->name('categories.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{category:id}', 'update')->name('update');
            Route::delete('{category:id}', 'destroy')->name('destroy');
        })->where(['scope' => '[a-z]+']);
    });
});
