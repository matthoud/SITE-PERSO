<?php

namespace App\Models;

use App\Enums\DataSource;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Commande du bot, synchronisée depuis le bot ou saisie à la main.
 *
 * `options` : permission, usage, options et sous-commandes, au format de
 * database/data/bot-import.json.
 *
 * @property DataSource $source
 * @property array{permission?: string|null, usage?: string|null, options?: list<array{name: string, type: string, description: string}>, subcommands?: list<array{name: string, description: string|null, usage: string|null, options: list<array{name: string, type: string, description: string}>}>}|null $options
 */
#[Fillable(['module', 'name', 'description', 'options', 'source', 'position', 'synced_at'])]
class BotCommand extends Model
{
    use Sortable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'source' => DataSource::class,
            'synced_at' => 'datetime',
        ];
    }
}
