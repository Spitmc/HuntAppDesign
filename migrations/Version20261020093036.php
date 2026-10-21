<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261020093036 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE run ADD clan_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE run ADD CONSTRAINT FK_5076A4C0BEAF84C8 FOREIGN KEY (clan_id) REFERENCES clan (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_5076A4C0BEAF84C8 ON run (clan_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE run DROP CONSTRAINT FK_5076A4C0BEAF84C8');
        $this->addSql('DROP INDEX IDX_5076A4C0BEAF84C8');
        $this->addSql('ALTER TABLE run DROP clan_id');
    }
}
