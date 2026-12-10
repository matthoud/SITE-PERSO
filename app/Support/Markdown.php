<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Rendu Markdown côté serveur, le même partout (pages publiques, futur aperçu de l'admin).
 *
 * Sécurité : le HTML brut saisi est retiré (html_input = strip) et les liens
 * dangereux (javascript:, vbscript:, data: hors images) sont refusés. CommonMark
 * échappe tout le reste : le résultat peut être affiché tel quel, sans passer
 * par un second assainisseur (HTML Purifier n'apporterait rien ici).
 */
class Markdown
{
    private static ?Environment $environment = null;

    public static function toHtml(?string $markdown): ?string
    {
        return self::document($markdown)['html'];
    }

    /**
     * Rendu complet : HTML avec des ancres sur les titres de niveau 2 et 3,
     * et sommaire correspondant.
     *
     * @return array{html: string|null, toc: list<array{id: string, text: string, level: int}>}
     */
    public static function document(?string $markdown): array
    {
        if ($markdown === null || trim($markdown) === '') {
            return ['html' => null, 'toc' => []];
        }

        $environment = self::environment();
        $document = (new MarkdownParser($environment))->parse($markdown);

        $toc = [];
        $used = [];

        foreach ($document->iterator() as $node) {
            if (! $node instanceof Heading || $node->getLevel() < 2 || $node->getLevel() > 3) {
                continue;
            }

            $text = trim(StringContainerHelper::getChildText($node));
            $base = Str::slug($text) ?: 'section';
            $id = $base;

            for ($i = 2; isset($used[$id]); $i++) {
                $id = $base.'-'.$i;
            }

            $used[$id] = true;
            $node->data->set('attributes/id', $id);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $node->getLevel()];
        }

        return [
            'html' => (string) (new HtmlRenderer($environment))->renderDocument($document),
            'toc' => $toc,
        ];
    }

    /** Durée de lecture estimée, en minutes (200 mots par minute, 1 minute minimum). */
    public static function readingMinutes(?string $markdown): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags((string) $markdown)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / 200));
    }

    private static function environment(): Environment
    {
        if (self::$environment === null) {
            self::$environment = new Environment([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 50,
            ]);
            self::$environment->addExtension(new CommonMarkCoreExtension);
            self::$environment->addExtension(new GithubFlavoredMarkdownExtension);
        }

        return self::$environment;
    }
}
