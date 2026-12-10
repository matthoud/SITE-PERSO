<?php

namespace App\Enums;

/**
 * Libellés français des énumérations, pour l'affichage et les listes de choix.
 *
 * @phpstan-require-implements \BackedEnum
 */
trait HasLabel
{
    abstract public function label(): string;

    /**
     * Liste de choix pour les formulaires : [['value' => …, 'label' => …], …].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => (string) $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
