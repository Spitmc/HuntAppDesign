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

#[ORM\Entity(repositoryClass: PrivateMessageRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_USER')"),
        new Get(security: "is_granted('ROLE_USER')"),
        new Post(security: "is_granted('ROLE_USER')"),
        new Patch(security: "is_granted('ROLE_USER')"),
        new Delete(security: "is_granted('ROLE_USER')"),
    ],
    normalizationContext: ['groups' => ['private_message:read']],
    denormalizationContext: ['groups' => ['private_message:write']]
)]
class PrivateMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 2000)]
    private ?string $privateMessageContent = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $privateMessageSentAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $privateMessageReadAt = null;

    #[ORM\ManyToOne(inversedBy: 'privatesMessages')]
    private ?User $sender = null;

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

    public function setPrivateMessageReadAt(\DateTimeImmutable $privateMessageReadAt): static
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
}
