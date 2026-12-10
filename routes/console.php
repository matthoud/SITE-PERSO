<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tâches planifiées. Une seule ligne cron sur le serveur :
| * * * * * cd /chemin/du/portail && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('portal:check-services')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('portal:prune-service-checks')->dailyAt('03:15');
Schedule::command('portal:sync-github')->hourly()->withoutOverlapping(30);
