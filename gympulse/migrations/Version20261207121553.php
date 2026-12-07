<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207121553 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Add with a temporary default so existing rows are backfilled as active,
        // then drop the default to keep the schema aligned with the entity mapping.
        $this->addSql('ALTER TABLE users ADD is_active TINYINT NOT NULL DEFAULT 1');
        $this->addSql('ALTER TABLE users ALTER COLUMN is_active DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users DROP is_active');
    }
}
