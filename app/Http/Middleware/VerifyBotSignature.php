<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authentifie les envois du bot Discord (aucune session, aucun cookie).
 *
 * - X-Portal-Timestamp : secondes Unix, écart de 5 minutes au plus (anti-rejeu).
 * - X-Portal-Signature : « sha256= » + HMAC-SHA256 de « horodatage.corps brut »
 *   avec PORTAL_BOT_SECRET, comparé en temps constant.
 * - Sans secret configuré (ou trop court), les routes n'existent pas (404).
 */
class VerifyBotSignature
{
    public const MAX_SKEW_SECONDS = 300;

    public const MAX_BODY_BYTES = 262_144;

    public const MIN_SECRET_LENGTH = 32;

    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('services.discord_bot.secret');

        if (! is_string($secret) || strlen($secret) < self::MIN_SECRET_LENGTH) {
            abort(404);
        }

        $body = $request->getContent();

        if (strlen($body) > self::MAX_BODY_BYTES) {
            abort(413, 'Corps trop volumineux.');
        }

        $timestamp = (string) $request->header('X-Portal-Timestamp', '');

        if (! ctype_digit($timestamp) || abs(now()->getTimestamp() - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            abort(401, 'Horodatage absent ou expiré.');
        }

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        if (! hash_equals($expected, (string) $request->header('X-Portal-Signature', ''))) {
            abort(401, 'Signature invalide.');
        }

        return $next($request);
    }
}
