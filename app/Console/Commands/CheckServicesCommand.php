<?php

namespace App\Console\Commands;

use App\Services\Monitoring\HttpServiceChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:check-services')]
#[Description('Vérifie les services en surveillance HTTP et met à jour leur statut (planifiée toutes les 5 minutes)')]
class CheckServicesCommand extends Command
{
    public function handle(HttpServiceChecker $checker): int
    {
        if (! config('portal.monitoring.http_enabled')) {
            $this->warn('Vérification HTTP désactivée (PORTAL_HTTP_CHECKS=false).');

            return self::SUCCESS;
        }

        $results = $checker->checkAll();

        foreach ($results as $id => $status) {
            $this->line("Service #{$id} : {$status->label()}");
        }
        $this->info(count($results).' service(s) vérifié(s).');

        return self::SUCCESS;
    }
}
