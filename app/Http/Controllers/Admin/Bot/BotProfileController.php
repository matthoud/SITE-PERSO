<?php

namespace App\Http\Controllers\Admin\Bot;

use App\Http\Controllers\Controller;
use App\Http\Middleware\VerifyBotSignature;
use App\Models\BotCommand;
use App\Models\BotFeature;
use App\Models\BotProfile;
use App\Models\BotRelease;
use App\Models\BotStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Présentation du bot sur le portail. Rien ici n'agit sur le bot lui-même :
 * le portail ne fait que décrire le bot ; son état arrive par le signal
 * signé du bot (Api\Integrations\DiscordHeartbeatController).
 */
class BotProfileController extends Controller
{
    public function edit(): Response
    {
        $profile = BotProfile::query()->first();
        $status = BotStatus::query()->first();

        return Inertia::render('admin/bot/profile', [
            'seo' => ['title' => 'Bot Discord · Administration'],
            'profile' => [
                'description' => $profile?->description,
                'objectives' => $profile?->objectives,
                'invite_url' => $profile?->invite_url,
            ],
            'status' => [
                'state' => $status?->state() ?? 'unknown',
                'version' => $status?->version,
                'last_heartbeat_at' => $status?->last_heartbeat_at?->toIso8601String(),
                // Seulement « configuré ou non » : le secret n'est jamais envoyé.
                'link_configured' => strlen((string) config('services.discord_bot.secret')) >= VerifyBotSignature::MIN_SECRET_LENGTH,
            ],
            'counts' => [
                'modules' => BotFeature::query()->where('is_upcoming', false)->count(),
                'upcoming' => BotFeature::query()->where('is_upcoming', true)->count(),
                'commands' => BotCommand::query()->count(),
                'releases' => BotRelease::query()->count(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'objectives' => ['nullable', 'string', 'max:20000'],
            'invite_url' => ['nullable', 'url:https', 'max:255'],
        ], [], [
            'description' => 'présentation',
            'objectives' => 'objectifs',
            'invite_url' => "lien d'invitation",
        ]);

        BotProfile::query()->firstOrNew()->fill($data)->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Présentation du bot enregistrée.']);

        return to_route('admin.bot.profile');
    }
}
