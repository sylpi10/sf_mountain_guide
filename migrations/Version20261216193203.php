<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216193203 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Photos : point focal (recadrage) des sorties et des activités';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE discipline ADD image_focus_x SMALLINT DEFAULT 50 NOT NULL, ADD image_focus_y SMALLINT DEFAULT 50 NOT NULL, ADD image_detail_focus_x SMALLINT DEFAULT 50 NOT NULL, ADD image_detail_focus_y SMALLINT DEFAULT 50 NOT NULL');
        $this->addSql('ALTER TABLE outing ADD image_focus_x SMALLINT DEFAULT 50 NOT NULL, ADD image_focus_y SMALLINT DEFAULT 50 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE discipline DROP image_focus_x, DROP image_focus_y, DROP image_detail_focus_x, DROP image_detail_focus_y');
        $this->addSql('ALTER TABLE outing DROP image_focus_x, DROP image_focus_y');
    }
}
