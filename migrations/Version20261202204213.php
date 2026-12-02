<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202204213 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add hashed accounts and member, librarian and administrator roles.';
    }
    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE account (id INT AUTO_INCREMENT NOT NULL, login VARCHAR(64) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(12) NOT NULL, member_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_7D3656A4AA08CB10 (login), UNIQUE INDEX UNIQ_7D3656A47597D3FE (member_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE account ADD CONSTRAINT FK_7D3656A47597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE account DROP FOREIGN KEY FK_7D3656A47597D3FE');
        $this->addSql('DROP TABLE account');
    }
}
