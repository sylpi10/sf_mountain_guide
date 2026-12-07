<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207233200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return "Newsletter en double opt-in : date d'inscription et date de confirmation des abonnés";
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE news_letter_subscriber ADD created_at DATETIME DEFAULT NULL, ADD confirmed_at DATETIME DEFAULT NULL');
        // abonnés existants : inscrits avant le double opt-in, considérés comme confirmés
        $this->addSql('UPDATE news_letter_subscriber SET created_at = NOW(), confirmed_at = NOW()');
        $this->addSql('ALTER TABLE news_letter_subscriber MODIFY created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE news_letter_subscriber DROP created_at, DROP confirmed_at');
    }
}
