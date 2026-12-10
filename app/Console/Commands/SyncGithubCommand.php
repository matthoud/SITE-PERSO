<?php

namespace App\Console\Commands;

use App\Services\Github\GithubSync;
use App\Services\Github\GithubSyncException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('portal:sync-github')]
#[Description('Met à jour le cache des dépôts GitHub publics (planifiée toutes les heures)')]
class SyncGithubCommand extends Command
{
    public function handle(GithubSync $sync): int
    {
        if (! config('portal.github.sync_enabled')) {
            $this->warn('Synchronisation GitHub désactivée (PORTAL_GITHUB_SYNC=false).');

            return self::SUCCESS;
        }

        try {
            $counts = $sync->sync();
        } catch (GithubSyncException $e) {
            Log::warning('Synchronisation GitHub : '.$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Dépôts publics : {$counts['added']} ajouté(s), {$counts['updated']} mis à jour, {$counts['removed']} retiré(s).");

        return self::SUCCESS;
    }
}
