<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Affichage des périodes à la française. Sans date, le libellé saisi est utilisé ;
 * sans date ni libellé, rien n'est affiché (on n'invente pas de période).
 */
class Period
{
    /** 21 → 28/11/2023 · 12/10 → 21/12/2023 · 08/12/2022 → 29/01/2023 */
    public static function long(?CarbonInterface $start, ?CarbonInterface $end, ?string $label = null): ?string
    {
        if ($start === null || $end === null) {
            return $label ?? $start?->format('d/m/Y');
        }

        if ($start->isSameMonth($end)) {
            return $start->format('d').' → '.$end->format('d/m/Y');
        }

        if ($start->isSameYear($end)) {
            return $start->format('d/m').' → '.$end->format('d/m/Y');
        }

        return $start->format('d/m/Y').' → '.$end->format('d/m/Y');
    }

    /** 11/2023 · 10 → 12/2023 · 12/2022 → 01/2023 */
    public static function short(?CarbonInterface $start, ?CarbonInterface $end, ?string $label = null): ?string
    {
        if ($start === null || $end === null) {
            return $label ?? $start?->format('m/Y');
        }

        if ($start->isSameMonth($end)) {
            return $start->format('m/Y');
        }

        if ($start->isSameYear($end)) {
            return $start->format('m').' → '.$end->format('m/Y');
        }

        return $start->format('m/Y').' → '.$end->format('m/Y');
    }

    /** 2022-2024 · 2023 */
    public static function years(?CarbonInterface $start, ?CarbonInterface $end, ?string $label = null): ?string
    {
        if ($label !== null) {
            return $label;
        }

        if ($start === null) {
            return null;
        }

        return $end === null || $start->year === $end->year ? (string) $start->year : $start->year.'-'.$end->year;
    }
}
