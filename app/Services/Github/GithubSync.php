<?php

namespace App\Services\Github;

use App\Models\GithubRepository;
use App\Models\Setting;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Synchronise le cache local des dépôts GitHub publics.
 *
 * - Seuls les dépôts publics du compte sont lus (/users/{compte}/repos, qui ne
 *   renvoie jamais de dépôt privé, et chaque dépôt est revérifié).
 * - Un dépôt devenu privé ou supprimé est retiré du cache ; le projet lié perd
 *   simplement son lien (clé étrangère « nullOnDelete »).
 * - En cas d'erreur, le cache n'est pas touché.
 * - Le jeton facultatif (GITHUB_TOKEN, lecture seule) ne sert qu'à relever la
 *   limite de requêtes : il reste côté serveur.
 */
class GithubSync
{
    public const STATUS_KEY = 'github_sync';

    private const MAX_PAGES = 10;

    /**
     * Nom du compte GitHub : PORTAL_GITHUB_USERNAME, sinon déduit du lien
     * GitHub des paramètres du site (https://github.com/{compte}).
     */
    public function username(): ?string
    {
        $configured = config('portal.github.username');
        $candidate = is_string($configured) && $configured !== '' ? $configured : null;

        if ($candidate === null) {
            $url = app(SiteSettings::class)->get('github_url');
            if (is_string($url) && preg_match('#^https://(?:www\.)?github\.com/([^/?\#]+)/?$#i', $url, $m) === 1) {
                $candidate = $m[1];
            }
        }

        return $candidate !== null && preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/', $candidate) === 1 ? $candidate : null;
    }

    public function hasToken(): bool
    {
        $token = config('services.github.token');

        return is_string($token) && $token !== '';
    }

    /**
     * @return array{added: int, updated: int, removed: int}
     *
     * @throws GithubSyncException
     */
    public function sync(): array
    {
        $username = $this->username();

        if ($username === null) {
            throw $this->fail('Aucun compte GitHub configuré (PORTAL_GITHUB_USERNAME ou lien GitHub des paramètres).');
        }

        $remote = $this->fetchRepositories($username);
        $known = GithubRepository::query()->get()->keyBy('github_id');
        $counts = ['added' => 0, 'updated' => 0, 'removed' => 0];
        $now = now();

        // Langages : une requête par dépôt, seulement s'il a changé (économise la limite).
        $languages = [];
        foreach ($remote as $id => $repo) {
            $cached = $known->get($id);
            $changed = $cached === null || $cached->languages === null
                || $cached->pushed_at?->toIso8601String() !== $repo['pushed_at']?->toIso8601String();
            $languages[$id] = $changed ? $this->fetchLanguages($repo['full_name']) : $cached->languages;
        }

        DB::transaction(function () use ($remote, $known, $languages, $now, &$counts): void {
            foreach ($remote as $id => $repo) {
                $model = $known->get($id) ?? new GithubRepository(['github_id' => $id]);
                $counts[$model->exists ? 'updated' : 'added']++;
                $model->fill([...$repo, 'languages' => $languages[$id], 'synced_at' => $now])->save();
            }

            $counts['removed'] = GithubRepository::query()->whereNotIn('github_id', array_keys($remote))->delete();
        });

        Setting::put(self::STATUS_KEY, [
            'ok' => true,
            'at' => $now->toIso8601String(),
            'message' => "{$counts['added']} ajouté(s), {$counts['updated']} mis à jour, {$counts['removed']} retiré(s).",
        ]);

        return $counts;
    }

    /**
     * Dernier passage enregistré (réussi ou non), pour l'administration.
     *
     * @return array{ok: bool, at: string, message: string}|null
     */
    public function lastRun(): ?array
    {
        $value = Setting::get(self::STATUS_KEY);

        return is_array($value) && isset($value['ok'], $value['at'], $value['message'])
            ? ['ok' => (bool) $value['ok'], 'at' => (string) $value['at'], 'message' => (string) $value['message']]
            : null;
    }

    /**
     * @return array<int, array{name: string, full_name: string, description: string|null, html_url: string, homepage: string|null, language: string|null, stargazers_count: int, is_archived: bool, pushed_at: CarbonImmutable|null}>
     */
    private function fetchRepositories(string $username): array
    {
        $repos = [];
        $includeForks = (bool) config('portal.github.include_forks');

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $items = $this->get("users/{$username}/repos", ['type' => 'owner', 'sort' => 'pushed', 'per_page' => 100, 'page' => $page])->json();

            if (! is_array($items)) {
                throw $this->fail('Réponse GitHub inattendue.');
            }

            foreach ($items as $item) {
                if (! is_array($item) || ! $this->isPublic($item) || (! $includeForks && ($item['fork'] ?? false) === true)) {
                    continue;
                }

                $repos[(int) $item['id']] = [
                    'name' => (string) $item['name'],
                    'full_name' => (string) $item['full_name'],
                    'description' => is_string($item['description'] ?? null) ? mb_substr($item['description'], 0, 1000) : null,
                    'html_url' => (string) $item['html_url'],
                    'homepage' => $this->httpsUrl($item['homepage'] ?? null),
                    'language' => is_string($item['language'] ?? null) ? mb_substr($item['language'], 0, 60) : null,
                    'stargazers_count' => max(0, (int) ($item['stargazers_count'] ?? 0)),
                    'is_archived' => (bool) ($item['archived'] ?? false),
                    'pushed_at' => is_string($item['pushed_at'] ?? null) ? CarbonImmutable::parse($item['pushed_at']) : null,
                ];
            }

            if (count($items) < 100) {
                return $repos;
            }
        }

        return $repos;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function isPublic(array $item): bool
    {
        return isset($item['id'], $item['name'], $item['full_name'], $item['html_url'])
            && ($item['private'] ?? true) === false
            && ($item['visibility'] ?? 'public') === 'public'
            && is_string($item['html_url'])
            && str_starts_with($item['html_url'], 'https://github.com/');
    }

    /**
     * @return array<string, int>
     */
    private function fetchLanguages(string $fullName): array
    {
        $data = $this->get("repos/{$fullName}/languages")->json();

        return is_array($data)
            ? array_map(intval(...), array_filter($data, fn (mixed $bytes, mixed $name): bool => is_string($name) && is_numeric($bytes), ARRAY_FILTER_USE_BOTH))
            : [];
    }

    private function httpsUrl(mixed $url): ?string
    {
        return is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false ? mb_substr($url, 0, 255) : null;
    }

    /**
     * @param  array<string, int|string>  $query
     *
     * @throws GithubSyncException
     */
    private function get(string $path, array $query = []): Response
    {
        try {
            return $this->client()->get($path, $query)->throw();
        } catch (ConnectionException) {
            throw $this->fail('GitHub injoignable (délai dépassé ou réseau).');
        } catch (RequestException $e) {
            $status = $e->response->status();
            $remaining = $e->response->header('X-RateLimit-Remaining');

            throw $this->fail(match (true) {
                $status === 404 => 'Compte ou dépôt GitHub introuvable.',
                $status === 401 => 'Jeton GitHub refusé (GITHUB_TOKEN invalide ou expiré).',
                $status === 429, $status === 403 && $remaining === '0' => 'Limite de requêtes GitHub atteinte : nouvel essai à la prochaine synchronisation.',
                default => "Erreur GitHub (HTTP {$status}).",
            });
        }
    }

    private function client(): PendingRequest
    {
        $request = Http::baseUrl('https://api.github.com')
            ->withUserAgent('PortailPerso/1.0')
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->connectTimeout(5)
            ->timeout(15);

        return $this->hasToken() ? $request->withToken((string) config('services.github.token')) : $request;
    }

    private function fail(string $message): GithubSyncException
    {
        Setting::put(self::STATUS_KEY, ['ok' => false, 'at' => now()->toIso8601String(), 'message' => $message]);

        return new GithubSyncException($message);
    }
}
