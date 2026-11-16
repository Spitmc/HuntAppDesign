<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\PrivateMessageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PrivateMessageRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_USER') and (object.getSender() == user or object.getReceiver() == user)"),
        new Post(securityPostDenormalize: "is_granted('ROLE_USER') and object.getSender() == user"),
        new Patch(denormalizationContext: ['groups' => ['private_message:mark_read']], security: "is_granted('ROLE_USER') and object.getReceiver() == user"),
        new Delete(security: "is_granted('ROLE_USER') and object.getSender() == user"),
    ],
    normalizationContext: ['groups' => ['private_message:read']],
    denormalizationContext: ['groups' => ['private_message:write']]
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
    private ?string $privateMessageContent = null;

    #[ORM\Column]
    #[Groups(['private_message:read'])]
    private ?\DateTimeImmutable $privateMessageSentAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['private_message:read', 'private_message:mark_read'])]
    private ?\DateTimeImmutable $privateMessageReadAt = null;

    #[ORM\ManyToOne(inversedBy: 'privatesMessages')]
    #[Groups(['private_message:read', 'private_message:write'])]
    private ?User $sender = null;

    #[ORM\ManyToOne(inversedBy: 'receivedPrivateMessages')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['private_message:read', 'private_message:write'])]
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
}
