<?php

namespace App\Console\Commands;

use App\Models\ServiceCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('portal:prune-service-checks')]
#[Description('Supprime les mesures brutes de plus de 90 jours (les statistiques par jour sont conservées)')]
class PruneServiceChecksCommand extends Command
{
    public const KEEP_DAYS = 90;

    public function handle(): int
    {
        $deleted = ServiceCheck::query()->where('checked_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
        $this->info("{$deleted} mesure(s) supprimée(s).");

        return self::SUCCESS;
    }
}
