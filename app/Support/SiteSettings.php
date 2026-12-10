<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

/**
 * Paramètres publics du site, modifiables dans l'admin (/admin/parametres).
 * Une valeur vide reprend celle de config/portal.php (donc du .env).
 * Rien de secret ici : tout est affiché sur le site.
 *
 * Enregistré en « scoped » dans le conteneur : lu une fois par requête.
 */
class SiteSettings
{
    /** Clé de la ligne `settings` qui regroupe ces paramètres. */
    public const KEY = 'site';

    public const FIELDS = ['site_name', 'owner', 'description', 'github_url', 'linkedin_url', 'contact_email'];

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    /**
     * @return array{site_name: string, owner: string, description: string, github_url: string|null, linkedin_url: string|null, contact_email: string|null}
     */
    public function all(): array
    {
        $stored = $this->stored();

        $value = function (string $key, mixed $default) use ($stored): ?string {
            foreach ([$stored[$key] ?? null, $default] as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    return $candidate;
                }
            }

            return null;
        };

        return [
            'site_name' => $value('site_name', config('app.name')) ?? '',
            'owner' => $value('owner', config('portal.owner')) ?? '',
            'description' => $value('description', config('portal.description')) ?? '',
            'github_url' => $value('github_url', config('portal.links.github')),
            'linkedin_url' => $value('linkedin_url', config('portal.links.linkedin')),
            'contact_email' => $value('contact_email', null),
        ];
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Valeurs telles qu'enregistrées (vide : valeur par défaut reprise).
     *
     * @return array<string, mixed>
     */
    public function stored(): array
    {
        if ($this->values === null) {
            try {
                $stored = Setting::get(self::KEY, []);
            } catch (Throwable) {
                // Base indisponible (page d'erreur) : valeurs par défaut.
                $stored = [];
            }
            $this->values = is_array($stored) ? $stored : [];
        }

        return $this->values;
    }

    /**
     * Valeurs reprises quand le champ est vide.
     *
     * @return array<string, string|null>
     */
    public function defaults(): array
    {
        $text = fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? $v : null;

        return [
            'site_name' => $text(config('app.name')),
            'owner' => $text(config('portal.owner')),
            'description' => $text(config('portal.description')),
            'github_url' => $text(config('portal.links.github')),
            'linkedin_url' => $text(config('portal.links.linkedin')),
            'contact_email' => null,
        ];
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function save(array $values): void
    {
        Setting::put(self::KEY, $values);
        $this->values = $values;
    }

    /**
     * Liens publics du pied de page (vides : non affichés).
     *
     * @return array<string, string>
     */
    public function links(): array
    {
        $all = $this->all();

        return array_filter([
            'github' => $all['github_url'],
            'linkedin' => $all['linkedin_url'],
            'email' => $all['contact_email'] === null ? null : 'mailto:'.$all['contact_email'],
        ]);
    }
}
