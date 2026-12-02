<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202203819 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add renewal count and replacement charges in centimes.';
    }
    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE loan ADD renewals INT DEFAULT 0 NOT NULL, ADD replacement_cents INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE loan DROP renewals, DROP replacement_cents');
    }
}
