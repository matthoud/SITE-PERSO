<?php

namespace App\Console\Commands;

use App\Support\DemoData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:demo {--remove : Supprime les données de démonstration} {--force : Autorise la commande en production}')]
#[Description('Ajoute ou supprime les données de démonstration (marquées « [Démo] »)')]
class DemoDataCommand extends Command
{
    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Refusé en production sans --force.');

            return self::FAILURE;
        }

        if ($this->option('remove')) {
            DemoData::remove();
            $this->info('Données de démonstration supprimées.');

            return self::SUCCESS;
        }

        DemoData::install();
        $this->info('Données de démonstration ajoutées. Suppression : php artisan portal:demo --remove');

        return self::SUCCESS;
    }
}
