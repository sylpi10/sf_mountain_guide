<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Type de tarif par ligne (groupe privé / sortie collective). Les tarifs hiver existants sont ceux des groupes privés ;
 * le ski de rando / hors-piste reçoit en plus son tarif de sortie collective.
 */
final class Version20261228120000 extends AbstractMigration
{
    private const WINTER_LINES = "UPDATE pricing_line l INNER JOIN pricing_group g ON g.id = l.pricing_group_id INNER JOIN pricing_section s ON s.id = g.section_id AND s.season = 'winter'";
    private const WINTER_GROUPS = "UPDATE pricing_group g INNER JOIN pricing_section s ON s.id = g.section_id AND s.season = 'winter'";

    public function getDescription(): string
    {
        return 'Tarifs : distinction groupe privé / sortie collective, reprise des tarifs hiver';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE pricing_line ADD audience VARCHAR(20) DEFAULT NULL');
        $this->addSql(self::WINTER_LINES." SET l.audience = 'private' WHERE l.price IS NOT NULL");

        // « pour 1 et 2 personnes » / « 400€/j » → « 1 à 2 personnes » / « 400 €/jour »
        $this->addSql(self::WINTER_LINES." SET l.label = REPLACE(TRIM(LEADING 'pour ' FROM l.label), '1 et 2 ', '1 à 2 ') WHERE l.label LIKE 'pour %personnes'");
        $this->addSql(self::WINTER_LINES." SET l.label_en = TRIM(LEADING 'for ' FROM l.label_en) WHERE l.label_en LIKE 'for %people'");
        $this->addSql(self::WINTER_LINES." SET l.price = REPLACE(l.price, '€/j', ' €/jour') WHERE l.price LIKE '%€/j'");

        // le titre du bloc est le nom de l'activité
        $this->addSql(self::WINTER_GROUPS." SET g.title = 'Ski de randonnée et hors-piste', g.title_en = 'Ski touring and off-piste skiing' WHERE g.title LIKE '%ski de rando%'");
        $this->addSql(self::WINTER_GROUPS." SET g.title = 'Cascade de glace', g.title_en = 'Ice climbing' WHERE g.title = 'Tarifs cascade de glace'");

        $this->addSql("INSERT INTO pricing_line (pricing_group_id, price, price_en, position, audience) SELECT g.id, '150 €/jour', '€150/day', (SELECT COALESCE(MAX(l.position), -1) + 1 FROM pricing_line l WHERE l.pricing_group_id = g.id), 'collective' FROM pricing_group g INNER JOIN pricing_section s ON s.id = g.section_id WHERE s.season = 'winter' AND g.title = 'Ski de randonnée et hors-piste'");
    }

    public function down(Schema $schema): void
    {
        // les libellés reformulés restent en place ; sans le type, une ligne collective serait trompeuse
        $this->addSql("DELETE FROM pricing_line WHERE audience = 'collective'");
        $this->addSql('ALTER TABLE pricing_line DROP audience');
    }
}
