<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202193736 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add subscription plans and members with dated memberships.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE library_member (id INT AUTO_INCREMENT NOT NULL, number VARCHAR(40) NOT NULL, name VARCHAR(160) NOT NULL, starts_on DATE NOT NULL, expires_on DATE NOT NULL, plan_id INT NOT NULL, UNIQUE INDEX UNIQ_DB0662F396901F54 (number), INDEX IDX_DB0662F3E899029B (plan_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE subscription_plan (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL, max_loans SMALLINT NOT NULL, loan_days SMALLINT NOT NULL, UNIQUE INDEX UNIQ_EA664B6377153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE library_member ADD CONSTRAINT FK_DB0662F3E899029B FOREIGN KEY (plan_id) REFERENCES subscription_plan (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE library_member DROP FOREIGN KEY FK_DB0662F3E899029B');
        $this->addSql('DROP TABLE library_member');
        $this->addSql('DROP TABLE subscription_plan');
    }
}
