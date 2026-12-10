<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Rubriques publiques réellement disponibles.
 */
class Sections
{
    /**
     * @return list<array{key: string, label: string, description: string, href: string}>
     */
    public static function available(): array
    {
        /** @var list<array{key: string, route: string, label: string, description: string}> $sections */
        $sections = config('portal.sections', []);
        $available = [];

        foreach ($sections as $section) {
            if (Route::has($section['route'])) {
                $available[] = [
                    'key' => $section['key'],
                    'label' => $section['label'],
                    'description' => $section['description'],
                    'href' => route($section['route'], absolute: false),
                ];
            }
        }

        return $available;
    }

    public static function href(string $key): ?string
    {
        foreach (self::available() as $section) {
            if ($section['key'] === $key) {
                return $section['href'];
            }
        }

        return null;
    }
}
