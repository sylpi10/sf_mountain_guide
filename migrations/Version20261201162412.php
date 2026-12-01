<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201162412 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE discipline ADD meta_description VARCHAR(255) DEFAULT NULL, ADD meta_description_en VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE outing ADD meta_description VARCHAR(255) DEFAULT NULL, ADD meta_description_en VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE discipline DROP meta_description, DROP meta_description_en');
        $this->addSql('ALTER TABLE outing DROP meta_description, DROP meta_description_en');
    }
}
