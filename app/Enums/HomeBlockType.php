<?php

namespace App\Enums;

/**
 * Types de blocs de la page d'accueil du portail.
 * Volontairement aucun bloc parcours, compétences ou expériences : ces contenus
 * appartiennent exclusivement au portfolio.
 */
enum HomeBlockType: string
{
    use HasLabel;

    case Intro = 'intro';
    case FeaturedProjects = 'featured_projects';
    case LatestProjects = 'latest_projects';
    case LatestDocumentations = 'latest_documentations';
    case BotNews = 'bot_news';
    case ServicesStatus = 'services_status';
    case Shortcuts = 'shortcuts';
    case GithubRepositories = 'github_repositories';
    case ActivityFeed = 'activity_feed';

    public function label(): string
    {
        return match ($this) {
            self::Intro => 'Présentation du portail',
            self::FeaturedProjects => 'Projets mis en avant',
            self::LatestProjects => 'Derniers projets mis à jour',
            self::LatestDocumentations => 'Dernières documentations',
            self::BotNews => 'Actualités du bot Discord',
            self::ServicesStatus => 'État des services',
            self::Shortcuts => 'Raccourcis vers les rubriques',
            self::GithubRepositories => 'Dépôts GitHub',
            self::ActivityFeed => 'Fil d\'actualité',
        };
    }

    /**
     * Nombre d'éléments affichés par défaut ; null : le bloc n'a pas de nombre réglable.
     */
    public function defaultLimit(): ?int
    {
        return match ($this) {
            self::FeaturedProjects, self::LatestProjects, self::GithubRepositories => 3,
            self::LatestDocumentations => 4,
            self::ActivityFeed => 5,
            default => null,
        };
    }
}
