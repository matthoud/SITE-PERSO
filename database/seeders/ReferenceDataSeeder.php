<?php

namespace Database\Seeders;

use App\Enums\HomeBlockType;
use App\Models\Competency;
use App\Models\HomeBlock;
use Illuminate\Database\Seeder;

/**
 * Données de référence, sans aucun contenu personnel : elles peuvent être
 * rejouées sans créer de doublon, en local comme en production.
 */
class ReferenceDataSeeder extends Seeder
{
    /**
     * Compétences du bloc 1 du référentiel du BTS SIO, telles que citées
     * sur les fiches de l'ancien portfolio. Les codes ne sont pas repris.
     *
     * @var list<string>
     */
    private const COMPETENCIES = [
        'Gérer le patrimoine informatique',
        "Répondre aux incidents et aux demandes d'assistance et d'évolution",
        "Développer la présence en ligne de l'organisation",
        'Travailler en mode projet',
        'Mettre à disposition des utilisateurs un service informatique',
        'Organiser son développement professionnel',
    ];

    /**
     * Blocs proposés par défaut sur l'accueil (ordre de la maquette validée),
     * réordonnables dans l'admin.
     *
     * @var list<HomeBlockType>
     */
    private const HOME_BLOCKS = [
        HomeBlockType::Intro,
        HomeBlockType::FeaturedProjects,
        HomeBlockType::LatestDocumentations,
        HomeBlockType::BotNews,
        HomeBlockType::ServicesStatus,
        HomeBlockType::ActivityFeed,
        HomeBlockType::Shortcuts,
    ];

    public function run(): void
    {
        foreach (self::COMPETENCIES as $position => $label) {
            Competency::query()->firstOrCreate(['label' => $label], ['position' => $position + 1]);
        }

        if (HomeBlock::query()->doesntExist()) {
            foreach (self::HOME_BLOCKS as $position => $type) {
                HomeBlock::query()->create(['type' => $type, 'position' => $position + 1]);
            }
        }
    }
}
