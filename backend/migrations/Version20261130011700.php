<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130011700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store city and phone on merchant applications.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE merchant ADD city VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE merchant ADD phone VARCHAR(30) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE merchant DROP city');
        $this->addSql('ALTER TABLE merchant DROP phone');
    }
}
