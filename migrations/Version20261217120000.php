<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sorties : bloc tarifaire de la page Tarifs (prix « à partir de » calculé)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outing ADD pricing_group_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE outing ADD CONSTRAINT FK_F2A10625BE4A29AF FOREIGN KEY (pricing_group_id) REFERENCES pricing_group (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_F2A10625BE4A29AF ON outing (pricing_group_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outing DROP FOREIGN KEY FK_F2A10625BE4A29AF');
        $this->addSql('DROP INDEX IDX_F2A10625BE4A29AF ON outing');
        $this->addSql('ALTER TABLE outing DROP pricing_group_id');
    }
}
