<?php

namespace App\Providers;

use App\Models\BotFeature;
use App\Models\BotRelease;
use App\Models\Documentation;
use App\Models\Experience;
use App\Models\Mission;
use App\Models\News;
use App\Models\Note;
use App\Models\PortfolioDocument;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SiteSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureModels();
        $this->configureProxies();
    }

    /**
     * Noms stables pour les relations polymorphes (médias, tags, actualités,
     * journal d'activité) : la base ne stocke pas de noms de classes PHP.
     */
    protected function configureModels(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'project' => Project::class,
            'documentation' => Documentation::class,
            'mission' => Mission::class,
            'experience' => Experience::class,
            'portfolio_document' => PortfolioDocument::class,
            'service' => Service::class,
            'bot_feature' => BotFeature::class,
            'bot_release' => BotRelease::class,
            'news' => News::class,
            'note' => Note::class,
        ]);

        // En développement : erreur sur le chargement paresseux, les attributs
        // absents et l'assignation silencieusement ignorée.
        Model::shouldBeStrict(! app()->isProduction());
    }

    /**
     * Le site est servi derrière un tunnel Cloudflare : sans cette confiance,
     * toutes les requêtes sembleraient venir du connecteur cloudflared, et la
     * limitation de débit traiterait tous les visiteurs comme un seul.
     */
    protected function configureProxies(): void
    {
        /** @var string $proxies */
        $proxies = config('app.trusted_proxies');

        TrustProxies::at(array_values(array_filter(array_map('trim', explode(',', $proxies)))));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
