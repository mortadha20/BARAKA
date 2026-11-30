<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261129153000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store customer pickup contact details on reservations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation ADD customer_name VARCHAR(180) DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation ADD customer_city VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation ADD customer_phone VARCHAR(30) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation DROP customer_name');
        $this->addSql('ALTER TABLE reservation DROP customer_city');
        $this->addSql('ALTER TABLE reservation DROP customer_phone');
    }
}
