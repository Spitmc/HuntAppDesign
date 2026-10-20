<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261020124805 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE message ADD clan_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FBEAF84C8 FOREIGN KEY (clan_id) REFERENCES clan (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_B6BD307FBEAF84C8 ON message (clan_id)');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT message_team_or_clan CHECK ((team_id IS NULL) <> (clan_id IS NULL))');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE message DROP CONSTRAINT message_team_or_clan');
        $this->addSql('ALTER TABLE message DROP CONSTRAINT FK_B6BD307FBEAF84C8');
        $this->addSql('DROP INDEX IDX_B6BD307FBEAF84C8');
        $this->addSql('ALTER TABLE message DROP clan_id');
    }
}
