<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202194459 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add loan history and unique active copy protection.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE loan (id INT AUTO_INCREMENT NOT NULL, due_on DATE NOT NULL, returned_on DATE DEFAULT NULL, started_on DATE NOT NULL, active_copy_id INT DEFAULT NULL, member_id INT NOT NULL, copy_id INT NOT NULL, UNIQUE INDEX UNIQ_C5D30D032B399B6C (active_copy_id), INDEX IDX_C5D30D037597D3FE (member_id), INDEX IDX_C5D30D03A8752772 (copy_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D032B399B6C FOREIGN KEY (active_copy_id) REFERENCES copy (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D037597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
        $this->addSql('ALTER TABLE loan ADD CONSTRAINT FK_C5D30D03A8752772 FOREIGN KEY (copy_id) REFERENCES copy (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D032B399B6C');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D037597D3FE');
        $this->addSql('ALTER TABLE loan DROP FOREIGN KEY FK_C5D30D03A8752772');
        $this->addSql('DROP TABLE loan');
    }
}
