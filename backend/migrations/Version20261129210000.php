<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261129210000 extends AbstractMigration
{
    private const PRIMARY_ADMIN_EMAIL = 'mortadhaboufeden17@gmail.com';

    public function getDescription(): string
    {
        return 'Secure identity links, OAuth exchange codes, client-bound refresh tokens, audit index and exclusive admin roles';
    }

    public function up(Schema $schema): void
    {
        $this->addSql($this->port('ALTER TABLE "user" ADD google_sub VARCHAR(255) DEFAULT NULL'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_user_google_sub ON "user" (google_sub)'));
        $this->addSql($this->port('ALTER TABLE refresh_token ADD client_hash VARCHAR(64) DEFAULT NULL'));
        $this->addSql($this->port('CREATE INDEX idx_audit_action ON audit_log ("action")'));
        $this->addSql($this->port('CREATE TABLE oauth_exchange_code (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, code_hash VARCHAR(64) NOT NULL, user_id INTEGER NOT NULL, expires_at DATETIME NOT NULL, consumed_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_OAUTH_EXCHANGE_USER FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_oauth_exchange_hash ON oauth_exchange_code (code_hash)'));
        $this->addSql($this->port('CREATE INDEX idx_oauth_exchange_user ON oauth_exchange_code (user_id)'));
    }

    public function postUp(Schema $schema): void
    {
        $users = $this->connection->fetchAllAssociative('SELECT id, email, roles FROM "user"');
        foreach ($users as $user) {
            $roles = json_decode((string) $user['roles'], true);
            if (!\is_array($roles)) {
                continue;
            }
            $isPrimary = hash_equals(self::PRIMARY_ADMIN_EMAIL, strtolower(trim((string) $user['email'])));
            $roles = array_values(array_filter(
                $roles,
                static fn ($role): bool => \is_string($role) && ($isPrimary
                    ? !\in_array($role, ['ROLE_SUPER_ADMIN'], true)
                    : !\in_array($role, ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN'], true)),
            ));
            if (!\in_array('ROLE_USER', $roles, true)) {
                $roles[] = 'ROLE_USER';
            }
            $this->connection->update('"user"', ['roles' => json_encode(array_values(array_unique($roles)))], ['id' => $user['id']]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql($this->port('DROP TABLE oauth_exchange_code'));
        $this->addSql($this->port('DROP INDEX idx_audit_action'));
        $this->addSql($this->port('DROP INDEX uniq_user_google_sub'));
        $this->addSql($this->port('ALTER TABLE "user" DROP COLUMN google_sub'));
        $this->addSql($this->port('ALTER TABLE refresh_token DROP COLUMN client_hash'));
    }

    private function port(string $sql): string
    {
        if (!$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return $sql;
        }

        return str_replace(
            ['INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL', 'CLOB', 'DATETIME'],
            ['SERIAL NOT NULL PRIMARY KEY', 'TEXT', 'TIMESTAMP(0) WITHOUT TIME ZONE'],
            $sql,
        );
    }
}
