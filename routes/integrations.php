<?php

use App\Http\Controllers\Api\Integrations\DiscordCommandsController;
use App\Http\Controllers\Api\Integrations\DiscordHeartbeatController;
use Illuminate\Support\Facades\Route;

/*
| Points d'entrée « machine » (préfixe /api/integrations, groupe « api » :
| ni session, ni cookie, ni CSRF). Chaque envoi est signé : voir
| App\Http\Middleware\VerifyBotSignature. Débit limité avant la signature.
*/
Route::middleware(['throttle:20,1', 'bot.signature'])->prefix('discord')->name('discord.')->group(function () {
    Route::post('heartbeat', DiscordHeartbeatController::class)->name('heartbeat');
    Route::post('commands', DiscordCommandsController::class)->name('commands');
});
