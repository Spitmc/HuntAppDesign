<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261001095108 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ALTER hunt_published_at DROP NOT NULL');
        $this->addSql('ALTER TABLE hunt ALTER difficulty_level SET NOT NULL');
        $this->addSql('ALTER TABLE location ALTER latitude TYPE DOUBLE PRECISION');
        $this->addSql('ALTER TABLE location ALTER longitude TYPE DOUBLE PRECISION');
        $this->addSql('ALTER TABLE riddle ALTER riddle_image DROP DEFAULT');
        $this->addSql('ALTER TABLE riddle ALTER riddle_image TYPE BYTEA USING riddle_image::bytea');
        $this->addSql('ALTER TABLE riddle ALTER tolerance_radius_meters DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE hunt ALTER hunt_published_at SET NOT NULL');
        $this->addSql('ALTER TABLE hunt ALTER difficulty_level DROP NOT NULL');
        $this->addSql('ALTER TABLE location ALTER latitude TYPE INT');
        $this->addSql('ALTER TABLE location ALTER longitude TYPE INT');
        $this->addSql('ALTER TABLE riddle ALTER riddle_image TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE riddle ALTER tolerance_radius_meters SET NOT NULL');
    }
}
