<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202202821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add FIFO reservations, unique active requests and copy holds.';
    }

    public function isTransactional(): bool { return false; }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, state VARCHAR(12) NOT NULL, hold_until DATE DEFAULT NULL, created_on DATE NOT NULL, active_edition_id INT DEFAULT NULL, copy_id INT DEFAULT NULL, held_copy_id INT DEFAULT NULL, member_id INT NOT NULL, edition_id INT NOT NULL, pickup_id INT NOT NULL, UNIQUE INDEX UNIQ_42C84955743CBD3 (held_copy_id), UNIQUE INDEX uniq_member_active_edition (member_id, active_edition_id), INDEX IDX_42C84955558A78A8 (active_edition_id), INDEX IDX_42C84955A8752772 (copy_id), INDEX IDX_42C849557597D3FE (member_id), INDEX IDX_42C8495574281A5E (edition_id), INDEX IDX_42C84955C26E160B (pickup_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955558A78A8 FOREIGN KEY (active_edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955A8752772 FOREIGN KEY (copy_id) REFERENCES copy (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955743CBD3 FOREIGN KEY (held_copy_id) REFERENCES copy (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C849557597D3FE FOREIGN KEY (member_id) REFERENCES library_member (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C8495574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955C26E160B FOREIGN KEY (pickup_id) REFERENCES library (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955558A78A8');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955A8752772');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955743CBD3');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849557597D3FE');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495574281A5E');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955C26E160B');
        $this->addSql('DROP TABLE reservation');
    }
}
