<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218203441 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Retention period before anonymisation per company (S03-B16).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organisation_company ADD anonymise_after_months SMALLINT DEFAULT 6 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organisation_company DROP anonymise_after_months');
    }
}
