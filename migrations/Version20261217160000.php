<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Textes des pages activité saisis avec l'ancien éditeur : des <div> séparés par <br><br>, sans intertitres.
 * Convertit chaque bloc en <p>, et les lignes listées ci-dessous en Titre (<h2>) ou Sous-titre (<h3>),
 * comme si on les avait reprises une à une dans CKEditor.
 *
 * Sans risque sur un texte déjà repris dans l'admin : seuls les textes contenant encore des <div> sont touchés,
 * et une ligne absente des listes reste un simple paragraphe.
 */
final class Version20261217160000 extends AbstractMigration
{
    private const TITLES = [
        // alpinisme, escalade, ski hors-piste, cascade de glace : la phrase d'accroche en gras
        'Découvrir les cimes ou repousser vos limites',
        'Discover the peaks or push your limits',
        'De la découverte au perfectionnement en grande voie',
        'From introductory climbing to multi-pitch classic routes',
        'Ski de Randonnée et Hors-Piste autour de Briançon',
        'Ski Touring and Off-Piste Skiing around Briançon',
        "L'éphémère féerie des structures glacées",
        'The ephemeral wonder of frozen waterfalls',
        // ski de randonnée
        'Ski de randonnée avec un guide de haute montagne à Briançon',
        'Ski touring with a mountain guide in Briançon',
        'Où pratiquer le ski de randonnée dans le Briançonnais ?',
        'Where to go ski touring around Briançon?',
        'Des sorties adaptées à votre niveau',
        'Ski touring adventures tailored to your ability',
        'Pourquoi partir avec un guide de haute montagne ?',
        'Why go ski touring with a mountain guide?',
        'En engagement privé ou en sortie collective',
        'Private guiding or group trips',
        'Quand pratiquer le ski de randonnée ?',
        'When is the best time for ski touring?',
    ];

    private const SUBTITLES = [
        // ski de randonnée
        'Serre Chevalier et la vallée de la Guisane',
        'Serre Chevalier and the Guisane Valley',
        'La vallée de la Clarée et Névache',
        'The Clarée Valley and Névache',
        'Montgenèvre et les Alpes italiennes',
        'Montgenèvre and the Italian Alps',
        'Le massif du Mont Thabor',
        'The Mont Thabor mountain range',
        'Le Queyras et les Écrins',
        'The Queyras and the Écrins',
        'Découvrir le ski de randonnée',
        'Discover ski touring',
        'Explorer de nouveaux itinéraires',
        'Explore new itineraries',
        'Partir plusieurs jours en montagne',
        'Spend several days in the mountains',
        'Atteindre un sommet',
        'Climb an Alpine summit',
        'Engagement privé',
        'Private guiding',
        'Sorties collectives',
        'Group trips',
    ];

    public function getDescription(): string
    {
        return 'Pages activité : textes de l\'ancien éditeur convertis en paragraphes, avec Titres et Sous-titres';
    }

    public function up(Schema $schema): void
    {
        $titles = array_flip(array_map(self::normalize(...), self::TITLES));
        $subtitles = array_flip(array_map(self::normalize(...), self::SUBTITLES));

        foreach ($this->connection->fetchAllAssociative('SELECT id, content, english_content FROM discipline') as $row) {
            foreach (['content', 'english_content'] as $column) {
                $html = (string) $row[$column];
                if (!str_contains($html, '<div>')) {
                    continue;
                }
                $this->addSql(
                    "UPDATE discipline SET $column = :html WHERE id = :id",
                    ['html' => self::convert($html, $titles, $subtitles), 'id' => $row['id']],
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        // pas de retour automatique : la sauvegarde faite par `make deploy` contient les textes d'origine
        $this->throwIrreversibleMigrationException();
    }

    /**
     * @param array<string, int> $titles
     * @param array<string, int> $subtitles
     */
    private static function convert(string $html, array $titles, array $subtitles): string
    {
        // <strong>Titre<br></strong><br> : le saut de ligne sort du gras, pour pouvoir découper sur les <br><br>
        $html = preg_replace('#(?:<br\s*/?>\s*)+</strong>#i', '</strong><br>', $html);
        $html = preg_replace('#<strong>\s*</strong>#i', '', $html);

        preg_match_all('#<div>(.*?)</div>#is', $html, $blocks);
        $out = [];
        foreach ($blocks[1] as $block) {
            foreach (preg_split('#(?:<br\s*/?>\s*){2,}#i', $block) as $part) {
                $part = trim(preg_replace('#^(?:&nbsp;|\x{a0}|\s)+|(?:<br\s*/?>|&nbsp;|\x{a0}|\s)+$#iu', '', $part));
                $text = self::normalize($part);
                if ('' === $text) {
                    continue;
                }
                $plain = htmlspecialchars(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($part), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'))), \ENT_NOQUOTES);
                $out[] = match (true) {
                    isset($titles[$text]) => "<h2>$plain</h2>",
                    isset($subtitles[$text]) => "<h3>$plain</h3>",
                    default => "<p>$part</p>",
                };
            }
        }

        return implode('', $out);
    }

    // comparaison insensible aux espaces insécables, aux entités HTML et aux apostrophes typographiques
    private static function normalize(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $text = str_replace(["\u{a0}", '’'], [' ', "'"], $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
