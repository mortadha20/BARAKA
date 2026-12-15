<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128234640 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql($this->port('CREATE TABLE "user" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, phone VARCHAR(30) DEFAULT NULL, locale VARCHAR(5) NOT NULL, status VARCHAR(255) NOT NULL, email_verified_at DATETIME DEFAULT NULL, verification_token_hash VARCHAR(64) DEFAULT NULL, verification_token_expires_at DATETIME DEFAULT NULL, reset_token_hash VARCHAR(64) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL)'));
        $this->addSql($this->port('CREATE INDEX idx_user_email ON "user" (email)'));
        $this->addSql($this->port('CREATE INDEX idx_user_status ON "user" (status)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_user_email ON "user" (email)'));
        $this->addSql($this->port('CREATE TABLE access_token (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_B6A2DD68A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_access_token_user ON access_token (user_id)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_access_token_hash ON access_token (token_hash)'));
        $this->addSql($this->port('CREATE TABLE audit_log (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, "action" VARCHAR(120) NOT NULL, subject_type VARCHAR(120) DEFAULT NULL, subject_id VARCHAR(64) DEFAULT NULL, context CLOB NOT NULL, ip VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, actor_id INTEGER DEFAULT NULL, CONSTRAINT FK_F6E1C0F510DAF24A FOREIGN KEY (actor_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_audit_created ON audit_log (created_at)'));
        $this->addSql($this->port('CREATE INDEX idx_audit_actor ON audit_log (actor_id)'));
        $this->addSql($this->port('CREATE TABLE contact_message (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, subject VARCHAR(180) DEFAULT NULL, body CLOB NOT NULL, status VARCHAR(255) NOT NULL, locale VARCHAR(5) NOT NULL, created_at DATETIME NOT NULL)'));
        $this->addSql($this->port('CREATE INDEX idx_contact_status ON contact_message (status)'));
        $this->addSql($this->port('CREATE TABLE food_category (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, icon VARCHAR(60) NOT NULL, position INTEGER NOT NULL)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_2E013E83989D9B62 ON food_category (slug)'));
        $this->addSql($this->port('CREATE TABLE governorate (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, code VARCHAR(10) NOT NULL)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_85F5D6BB77153098 ON governorate (code)'));
        $this->addSql($this->port('CREATE TABLE city (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, name_ar VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, governorate_id INTEGER NOT NULL, CONSTRAINT FK_2D5B0234B5FFB04E FOREIGN KEY (governorate_id) REFERENCES governorate (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_2D5B0234989D9B62 ON city (slug)'));
        $this->addSql($this->port('CREATE INDEX idx_city_governorate ON city (governorate_id)'));
        $this->addSql($this->port('CREATE TABLE merchant (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, status VARCHAR(255) NOT NULL, company_name VARCHAR(255) NOT NULL, tax_id VARCHAR(30) DEFAULT NULL, message VARCHAR(500) DEFAULT NULL, submitted_at DATETIME NOT NULL, reviewed_at DATETIME DEFAULT NULL, review_note VARCHAR(500) DEFAULT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_74AB25E1A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_merchant_user ON merchant (user_id)'));
        $this->addSql($this->port('CREATE TABLE business (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(190) NOT NULL, description CLOB NOT NULL, address VARCHAR(255) NOT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, logo_path VARCHAR(255) DEFAULT NULL, cover_path VARCHAR(255) DEFAULT NULL, pickup_instructions VARCHAR(500) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, is_active BOOLEAN NOT NULL, verified_at DATETIME DEFAULT NULL, rating_avg DOUBLE PRECISION NOT NULL, rating_count INTEGER NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, merchant_id INTEGER NOT NULL, category_id INTEGER NOT NULL, city_id INTEGER NOT NULL, CONSTRAINT FK_8D36E386796D554 FOREIGN KEY (merchant_id) REFERENCES merchant (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_8D36E3812469DE2 FOREIGN KEY (category_id) REFERENCES food_category (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_8D36E388BAC62AF FOREIGN KEY (city_id) REFERENCES city (id) NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_business_city ON business (city_id)'));
        $this->addSql($this->port('CREATE INDEX idx_business_category ON business (category_id)'));
        $this->addSql($this->port('CREATE INDEX idx_business_active ON business (is_active)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_business_slug ON business (slug)'));
        $this->addSql($this->port('CREATE INDEX IDX_8D36E386796D554 ON business (merchant_id)'));
        $this->addSql($this->port('CREATE TABLE basket (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(180) NOT NULL, description CLOB DEFAULT NULL, original_price INTEGER NOT NULL, price INTEGER NOT NULL, quantity_total INTEGER NOT NULL, quantity_available INTEGER NOT NULL, pickup_start DATETIME NOT NULL, pickup_end DATETIME NOT NULL, image_path VARCHAR(255) DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, business_id INTEGER NOT NULL, CONSTRAINT FK_2246507BA89DB457 FOREIGN KEY (business_id) REFERENCES business (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_basket_business ON basket (business_id)'));
        $this->addSql($this->port('CREATE INDEX idx_basket_active ON basket (is_active)'));
        $this->addSql($this->port('CREATE INDEX idx_basket_pickup ON basket (pickup_start, pickup_end)'));
        $this->addSql($this->port('CREATE TABLE basket_image (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, path VARCHAR(255) NOT NULL, alt VARCHAR(180) DEFAULT NULL, position INTEGER NOT NULL, basket_id INTEGER NOT NULL, CONSTRAINT FK_93454F651BE1FB52 FOREIGN KEY (basket_id) REFERENCES basket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_basket_image_basket ON basket_image (basket_id)'));
        $this->addSql($this->port('CREATE TABLE pickup_slot (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, capacity INTEGER NOT NULL, quantity_available INTEGER NOT NULL, basket_id INTEGER NOT NULL, CONSTRAINT FK_D24398051BE1FB52 FOREIGN KEY (basket_id) REFERENCES basket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_slot_basket ON pickup_slot (basket_id)'));
        $this->addSql($this->port('CREATE TABLE address (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, label VARCHAR(80) NOT NULL, street VARCHAR(255) NOT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, is_default BOOLEAN NOT NULL, user_id INTEGER NOT NULL, city_id INTEGER NOT NULL, CONSTRAINT FK_D4E6F81A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_D4E6F818BAC62AF FOREIGN KEY (city_id) REFERENCES city (id) NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_address_user ON address (user_id)'));
        $this->addSql($this->port('CREATE INDEX IDX_D4E6F818BAC62AF ON address (city_id)'));
        $this->addSql($this->port('CREATE TABLE favorite (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, business_id INTEGER NOT NULL, CONSTRAINT FK_68C58ED9A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_68C58ED9A89DB457 FOREIGN KEY (business_id) REFERENCES business (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_favorite_user_business ON favorite (user_id, business_id)'));
        $this->addSql($this->port('CREATE INDEX IDX_68C58ED9A76ED395 ON favorite (user_id)'));
        $this->addSql($this->port('CREATE INDEX IDX_68C58ED9A89DB457 ON favorite (business_id)'));
        $this->addSql($this->port('CREATE TABLE impact_record (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, recorded_at DATE NOT NULL, meals_saved INTEGER NOT NULL, active_businesses INTEGER NOT NULL, active_customers INTEGER NOT NULL, co2_saved_kg INTEGER NOT NULL, label VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_impact_date ON impact_record (recorded_at)'));
        $this->addSql($this->port('CREATE TABLE newsletter_subscriber (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, locale VARCHAR(5) NOT NULL, created_at DATETIME NOT NULL)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_newsletter_email ON newsletter_subscriber (email)'));
        $this->addSql($this->port('CREATE TABLE notification (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(180) NOT NULL, body CLOB NOT NULL, type VARCHAR(60) NOT NULL, is_read BOOLEAN NOT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_notification_user ON notification (user_id)'));
        $this->addSql($this->port('CREATE TABLE refresh_token (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, family_id VARCHAR(36) NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_C74F2195A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_refresh_token_user ON refresh_token (user_id)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_refresh_token_hash ON refresh_token (token_hash)'));
        $this->addSql($this->port('CREATE TABLE reservation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, reference VARCHAR(24) NOT NULL, quantity INTEGER NOT NULL, unit_price INTEGER NOT NULL, total_amount INTEGER NOT NULL, status VARCHAR(255) NOT NULL, payment_method VARCHAR(255) NOT NULL, pickup_code VARCHAR(12) NOT NULL, pickup_start DATETIME NOT NULL, pickup_end DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INTEGER NOT NULL, basket_id INTEGER NOT NULL, slot_id INTEGER DEFAULT NULL, CONSTRAINT FK_42C84955A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_42C849551BE1FB52 FOREIGN KEY (basket_id) REFERENCES basket (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_42C8495559E5119C FOREIGN KEY (slot_id) REFERENCES pickup_slot (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_reservation_user ON reservation (user_id)'));
        $this->addSql($this->port('CREATE INDEX idx_reservation_basket ON reservation (basket_id)'));
        $this->addSql($this->port('CREATE INDEX idx_reservation_status ON reservation (status)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_reservation_reference ON reservation (reference)'));
        $this->addSql($this->port('CREATE INDEX IDX_42C8495559E5119C ON reservation (slot_id)'));
        $this->addSql($this->port('CREATE TABLE payment (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, reference VARCHAR(36) NOT NULL, amount INTEGER NOT NULL, currency VARCHAR(3) NOT NULL, method VARCHAR(255) NOT NULL, status VARCHAR(255) NOT NULL, gateway_reference VARCHAR(128) DEFAULT NULL, webhook_signature VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, reservation_id INTEGER NOT NULL, CONSTRAINT FK_6D28840DB83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_6D28840DAEA34913 ON payment (reference)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_6D28840DB83297E7 ON payment (reservation_id)'));
        $this->addSql($this->port('CREATE INDEX idx_payment_status ON payment (status)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_payment_reference ON payment (gateway_reference)'));
        $this->addSql($this->port('CREATE TABLE review (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, rating INTEGER NOT NULL, comment CLOB NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, user_id INTEGER NOT NULL, business_id INTEGER NOT NULL, CONSTRAINT FK_794381C6A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_794381C6A89DB457 FOREIGN KEY (business_id) REFERENCES business (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE INDEX idx_review_business ON review (business_id)'));
        $this->addSql($this->port('CREATE INDEX idx_review_status ON review (status)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX uniq_review_user_business ON review (user_id, business_id)'));
        $this->addSql($this->port('CREATE INDEX IDX_794381C6A76ED395 ON review (user_id)'));
        $this->addSql($this->port('CREATE TABLE user_profile (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, bio VARCHAR(500) DEFAULT NULL, avatar_path VARCHAR(255) DEFAULT NULL, city VARCHAR(120) DEFAULT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_D95AB405A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)'));
        $this->addSql($this->port('CREATE UNIQUE INDEX UNIQ_D95AB405A76ED395 ON user_profile (user_id)'));
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql($this->port('DROP TABLE "user"'));
        $this->addSql($this->port('DROP TABLE access_token'));
        $this->addSql($this->port('DROP TABLE address'));
        $this->addSql($this->port('DROP TABLE audit_log'));
        $this->addSql($this->port('DROP TABLE basket'));
        $this->addSql($this->port('DROP TABLE basket_image'));
        $this->addSql($this->port('DROP TABLE business'));
        $this->addSql($this->port('DROP TABLE city'));
        $this->addSql($this->port('DROP TABLE contact_message'));
        $this->addSql($this->port('DROP TABLE favorite'));
        $this->addSql($this->port('DROP TABLE food_category'));
        $this->addSql($this->port('DROP TABLE governorate'));
        $this->addSql($this->port('DROP TABLE impact_record'));
        $this->addSql($this->port('DROP TABLE merchant'));
        $this->addSql($this->port('DROP TABLE newsletter_subscriber'));
        $this->addSql($this->port('DROP TABLE notification'));
        $this->addSql($this->port('DROP TABLE payment'));
        $this->addSql($this->port('DROP TABLE pickup_slot'));
        $this->addSql($this->port('DROP TABLE refresh_token'));
        $this->addSql($this->port('DROP TABLE reservation'));
        $this->addSql($this->port('DROP TABLE review'));
        $this->addSql($this->port('DROP TABLE user_profile'));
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
