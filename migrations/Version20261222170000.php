<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Mention générale par onglet de la page tarifs (hiver / été). La note « encadrement + prêt du matériel de sécurité »
 * du bloc ski de rando / hors-piste devient la mention de tout l'onglet hiver.
 */
final class Version20261222170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Page tarifs : mention générale hiver / été, reprise de la note du bloc ski de rando et hors-piste';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE pricing_page ADD winter_note LONGTEXT DEFAULT NULL, ADD winter_note_en LONGTEXT DEFAULT NULL, ADD summer_note LONGTEXT DEFAULT NULL, ADD summer_note_en LONGTEXT DEFAULT NULL');
        foreach (['note', 'note_en'] as $column) {
            $this->addSql("UPDATE pricing_page SET winter_$column = (SELECT g.$column FROM pricing_group g INNER JOIN pricing_section s ON s.id = g.section_id WHERE s.season = 'winter' AND g.note LIKE '%DVA%' ORDER BY g.position, g.id LIMIT 1)");
        }
        // seule la note reprise est retirée des blocs, une autre note resterait en place
        $this->addSql("UPDATE pricing_group g INNER JOIN pricing_section s ON s.id = g.section_id INNER JOIN pricing_page p ON p.winter_note = g.note SET g.note = NULL, g.note_en = NULL WHERE s.season = 'winter'");
    }

    public function down(Schema $schema): void
    {
        // la mention retourne sur le premier bloc hiver
        $this->addSql("UPDATE pricing_group g INNER JOIN (SELECT g2.id FROM pricing_group g2 INNER JOIN pricing_section s ON s.id = g2.section_id WHERE s.season = 'winter' ORDER BY s.position, s.id, g2.position, g2.id LIMIT 1) f ON f.id = g.id INNER JOIN pricing_page p ON p.winter_note IS NOT NULL SET g.note = p.winter_note, g.note_en = p.winter_note_en WHERE g.note IS NULL");
        $this->addSql('ALTER TABLE pricing_page DROP winter_note, DROP winter_note_en, DROP summer_note, DROP summer_note_en');
    }
}
