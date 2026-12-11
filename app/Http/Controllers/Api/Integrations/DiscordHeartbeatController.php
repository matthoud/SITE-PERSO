<?php

namespace App\Http\Controllers\Api\Integrations;

use App\Http\Controllers\Controller;
use App\Models\BotStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Signal de vie du bot (toutes les 60 s). Le bot passe « hors ligne » de
 * lui-même à l'affichage après portal.bot_offline_after_minutes sans signal.
 */
class DiscordHeartbeatController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'version' => ['nullable', 'string', 'max:40', 'regex:/^[0-9A-Za-z.+-]+$/'],
            'started_at' => ['required', 'date', 'before_or_equal:+5 minutes'],
            'guild_count' => ['required', 'integer', 'min:0', 'max:10000000'],
            'member_count' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'active_modules' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        BotStatus::current()->fill([
            ...$data,
            'is_online' => true,
            'last_heartbeat_at' => now(),
        ])->save();

        return response()->noContent();
    }
}
