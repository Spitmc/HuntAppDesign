<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\ClanMessageInput;
use App\Repository\MessageRepository;
use App\State\ClanMessageProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[Assert\Expression(
    '(this.getTeam() === null) !== (this.getClan() === null)',
    message: 'Un message doit être posté soit dans une équipe, soit dans un clan.'
)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or object.getSender() == user"),
        new Post(security: "is_granted('ROLE_USER')"),
        new Patch(security: "is_granted('ROLE_ADMIN') or object.getSender() == user"),
        new Delete(security: "is_granted('ROLE_ADMIN') or object.getSender() == user"),
    ],
    normalizationContext: ['groups' => ['message:read']],
    denormalizationContext: ['groups' => ['message:write']]
)]
#[ApiResource(
    uriTemplate: '/clans/{clanId}/messages',
    shortName: 'ClanMessage',
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER')",
            order: ['sendAt' => 'DESC'],
            name: 'clan_messages'
        ),
        new Post(
            security: "is_granted('ROLE_USER')",
            input: ClanMessageInput::class,
            read: false,
            denormalizationContext: ['groups' => ['clan_message:write']],
            processor: ClanMessageProcessor::class,
            name: 'clan_message_post'
        ),
    ],
    uriVariables: [
        'clanId' => new Link(
            toProperty: 'clan',
            fromClass: Clan::class,
            security: 'clan.hasMember(user)',
            securityMessage: 'Vous ne faites pas partie de ce clan.'
        ),
    ],
    normalizationContext: ['groups' => ['clan_message:read']]
)]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['message:read', 'clan_message:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 2000)]
    #[Groups(['message:read', 'message:write', 'clan_message:read'])]
    #[Assert\NotBlank(message: 'Le contenu du message est obligatoire.')]
    #[Assert\Length(max: 2000, maxMessage: 'Le contenu du message ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $messageContent = null;

    #[ORM\Column]
    #[Groups(['message:read', 'clan_message:read'])]
    private ?\DateTimeImmutable $sendAt = null;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    #[Groups(['message:read', 'message:write'])]
    private ?User $sender = null;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    #[Groups(['message:read', 'message:write'])]
    private ?Team $team = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Clan $clan = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMessageContent(): ?string
    {
        return $this->messageContent;
    }

    public function setMessageContent(string $messageContent): static
    {
        $this->messageContent = $messageContent;

        return $this;
    }

    public function getSendAt(): ?\DateTimeImmutable
    {
        return $this->sendAt;
    }

    public function setSendAt(\DateTimeImmutable $sendAt): static
    {
        $this->sendAt = $sendAt;

        return $this;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): static
    {
        $this->sender = $sender;

        return $this;
    }

    #[Groups(['clan_message:read'])]
    public function getSenderId(): ?int
    {
        return $this->sender?->getId();
    }

    #[Groups(['clan_message:read'])]
    public function getSenderNickname(): ?string
    {
        return $this->sender?->getUserNickname();
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    public function getClan(): ?Clan
    {
        return $this->clan;
    }

    public function setClan(?Clan $clan): static
    {
        $this->clan = $clan;

        return $this;
    }
}
