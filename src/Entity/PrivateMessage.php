<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\PrivateMessageInput;
use App\Repository\PrivateMessageRepository;
use App\State\PrivateConversationProvider;
use App\State\PrivateMessageProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PrivateMessageRepository::class)]
#[Assert\Expression(
    'this.getSender() === null or this.getSender() !== this.getReceiver()',
    message: 'Vous ne pouvez pas vous envoyer un message à vous-même.'
)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_USER') and (object.getSender() == user or object.getReceiver() == user)"),
        new Patch(denormalizationContext: ['groups' => ['private_message:mark_read']], security: "is_granted('ROLE_USER') and object.getReceiver() == user"),
        new Delete(security: "is_granted('ROLE_USER') and object.getSender() == user"),
    ],
    normalizationContext: ['groups' => ['private_message:read']]
)]
#[ApiResource(
    uriTemplate: '/users/{userId}/private_messages',
    shortName: 'PrivateConversation',
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER')",
            paginationItemsPerPage: 50,
            provider: PrivateConversationProvider::class,
            name: 'private_conversation'
        ),
        new Post(
            security: "is_granted('ROLE_USER')",
            input: PrivateMessageInput::class,
            read: false,
            denormalizationContext: ['groups' => ['private_message:send']],
            processor: PrivateMessageProcessor::class,
            name: 'private_message_send'
        ),
    ],
    uriVariables: [
        'userId' => new Link(toProperty: 'receiver', fromClass: User::class),
    ],
    normalizationContext: ['groups' => ['private_message:read']]
)]
class PrivateMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['private_message:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 2000)]
    #[Groups(['private_message:read', 'private_message:write'])]
    #[Assert\NotBlank(message: 'Le contenu du message est obligatoire.')]
    #[Assert\Length(max: 2000, maxMessage: 'Le contenu du message ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $privateMessageContent = null;

    #[ORM\Column]
    #[Groups(['private_message:read'])]
    private ?\DateTimeImmutable $privateMessageSentAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['private_message:read', 'private_message:mark_read'])]
    private ?\DateTimeImmutable $privateMessageReadAt = null;

    #[ORM\ManyToOne(inversedBy: 'privatesMessages')]
    #[Groups(['private_message:read'])]
    private ?User $sender = null;

    #[ORM\ManyToOne(inversedBy: 'receivedPrivateMessages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['private_message:read', 'private_message:write'])]
    #[Assert\NotNull(message: 'Le destinataire est obligatoire.')]
    private ?User $receiver = null;

    public function __construct()
    {
        $this->privateMessageSentAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrivateMessageContent(): ?string
    {
        return $this->privateMessageContent;
    }

    public function setPrivateMessageContent(string $privateMessageContent): static
    {
        $this->privateMessageContent = $privateMessageContent;

        return $this;
    }

    public function getPrivateMessageSentAt(): ?\DateTimeImmutable
    {
        return $this->privateMessageSentAt;
    }

    public function setPrivateMessageSentAt(\DateTimeImmutable $privateMessageSentAt): static
    {
        $this->privateMessageSentAt = $privateMessageSentAt;

        return $this;
    }

    public function getPrivateMessageReadAt(): ?\DateTimeImmutable
    {
        return $this->privateMessageReadAt;
    }

    public function setPrivateMessageReadAt(?\DateTimeImmutable $privateMessageReadAt): static
    {
        $this->privateMessageReadAt = $privateMessageReadAt;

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

    public function getReceiver(): ?User
    {
        return $this->receiver;
    }

    public function setReceiver(?User $receiver): static
    {
        $this->receiver = $receiver;

        return $this;
    }

    #[Groups(['private_message:read'])]
    public function getSenderId(): ?int
    {
        return $this->sender?->getId();
    }
}
