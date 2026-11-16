<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261116085755 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE choice DROP CONSTRAINT fk_c1ab5a92d25ee088');
        $this->addSql('ALTER TABLE choice ALTER riddle_id SET NOT NULL');
        $this->addSql('ALTER TABLE choice ADD CONSTRAINT FK_C1AB5A92D25EE088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE include_to DROP CONSTRAINT fk_82b07f4bd25ee088');
        $this->addSql('ALTER TABLE include_to ADD CONSTRAINT FK_82B07F4BD25EE088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE private_message ADD receiver_id INT NOT NULL');
        $this->addSql('ALTER TABLE private_message ALTER private_message_read_at DROP NOT NULL');
        $this->addSql('ALTER TABLE private_message ADD CONSTRAINT FK_4744FC9BCD53EDB6 FOREIGN KEY (receiver_id) REFERENCES "user" (id) NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_4744FC9BCD53EDB6 ON private_message (receiver_id)');
        $this->addSql('ALTER TABLE riddle DROP CONSTRAINT fk_6c00aa812585a34b');
        $this->addSql('ALTER TABLE riddle ADD CONSTRAINT FK_6C00AA812585A34B FOREIGN KEY (hunt_id) REFERENCES hunt (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE step DROP CONSTRAINT fk_43b9fe3cd25ee088');
        $this->addSql('ALTER TABLE step ADD CONSTRAINT FK_43B9FE3CD25EE088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE choice DROP CONSTRAINT FK_C1AB5A92D25EE088');
        $this->addSql('ALTER TABLE choice ALTER riddle_id DROP NOT NULL');
        $this->addSql('ALTER TABLE choice ADD CONSTRAINT fk_c1ab5a92d25ee088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE include_to DROP CONSTRAINT FK_82B07F4BD25EE088');
        $this->addSql('ALTER TABLE include_to ADD CONSTRAINT fk_82b07f4bd25ee088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE private_message DROP CONSTRAINT FK_4744FC9BCD53EDB6');
        $this->addSql('DROP INDEX IDX_4744FC9BCD53EDB6');
        $this->addSql('ALTER TABLE private_message DROP receiver_id');
        $this->addSql('ALTER TABLE private_message ALTER private_message_read_at SET NOT NULL');
        $this->addSql('ALTER TABLE riddle DROP CONSTRAINT FK_6C00AA812585A34B');
        $this->addSql('ALTER TABLE riddle ADD CONSTRAINT fk_6c00aa812585a34b FOREIGN KEY (hunt_id) REFERENCES hunt (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE step DROP CONSTRAINT FK_43B9FE3CD25EE088');
        $this->addSql('ALTER TABLE step ADD CONSTRAINT fk_43b9fe3cd25ee088 FOREIGN KEY (riddle_id) REFERENCES riddle (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }
}
