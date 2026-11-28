<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\FriendRequestInput;
use App\Enum\friendshipStatusEnum;
use App\Repository\BeFriendRepository;
use App\State\FriendAcceptProcessor;
use App\State\FriendDeclineProcessor;
use App\State\FriendRequestProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BeFriendRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN') or object.involves(user)"),
        new Post(
            security: "is_granted('ROLE_USER')",
            input: FriendRequestInput::class,
            denormalizationContext: ['groups' => ['friend:request']],
            processor: FriendRequestProcessor::class
        ),
        new Delete(security: "is_granted('ROLE_ADMIN') or object.involves(user)"),
        new Patch(
            uriTemplate: '/be_friends/{id}/accept',
            security: 'object.isAddressedTo(user)',
            input: false,
            processor: FriendAcceptProcessor::class,
            name: 'befriend_accept'
        ),
        new Patch(
            uriTemplate: '/be_friends/{id}/decline',
            security: 'object.isAddressedTo(user)',
            input: false,
            processor: FriendDeclineProcessor::class,
            name: 'befriend_decline'
        ),
    ],
    normalizationContext: ['groups' => ['befriend:read']]
)]
#[ORM\UniqueConstraint(name: 'unique_friend_request', columns: ['requester_id', 'addressee_id'])]
#[UniqueEntity(fields: ['requester', 'addressee'], message: 'Une demande d\'ami existe déjà entre ces deux joueurs.')]
#[Assert\Expression(
    'this.getRequester() === null or this.getRequester() !== this.getAddressee()',
    message: 'Vous ne pouvez pas vous demander vous-même en ami.'
)]
class BeFriend
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['befriend:read'])]
    private ?int $id = null;

    #[ORM\Column(type: 'string', enumType: friendshipStatusEnum::class)]
    #[Groups(['befriend:read', 'befriend:write'])]
    #[Assert\NotNull(message: 'Le statut de l\'amitié est obligatoire.')]
    private ?friendshipStatusEnum $friendshipStatus = null;

    #[ORM\Column]
    #[Groups(['befriend:read'])]
    private ?\DateTimeImmutable $requestedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['befriend:read'])]
    private ?\DateTimeImmutable $respondedAt = null;

    #[ORM\ManyToOne(inversedBy: 'requested')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['befriend:read', 'befriend:write'])]
    #[Assert\NotNull(message: 'Le demandeur est obligatoire.')]
    private ?User $requester = null;

    #[ORM\ManyToOne(inversedBy: 'addressed')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['befriend:read', 'befriend:write'])]
    #[Assert\NotNull(message: 'Le destinataire est obligatoire.')]
    private ?User $addressee = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFriendshipStatus(): ?string
    {
        return $this->friendshipStatus?->value;
    }

    public function setFriendshipStatus(friendshipStatusEnum $friendshipStatus): static
    {
        $this->friendshipStatus = $friendshipStatus;

        return $this;
    }

    public function getRequestedAt(): ?\DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function setRequestedAt(?\DateTimeImmutable $requestedAt): static
    {
        $this->requestedAt = $requestedAt;

        return $this;
    }

    public function getRespondedAt(): ?\DateTimeImmutable
    {
        return $this->respondedAt;
    }

    public function setRespondedAt(?\DateTimeImmutable $respondedAt): static
    {
        $this->respondedAt = $respondedAt;

        return $this;
    }

    public function getRequester(): ?User
    {
        return $this->requester;
    }

    public function setRequester(?User $requester): static
    {
        $this->requester = $requester;

        return $this;
    }

    public function getAddressee(): ?User
    {
        return $this->addressee;
    }

    public function setAddressee(?User $addressee): static
    {
        $this->addressee = $addressee;

        return $this;
    }

    public function isRequestedBy(?User $user): bool
    {
        return null !== $user && $this->requester?->getId() === $user->getId();
    }

    public function isAddressedTo(?User $user): bool
    {
        return null !== $user && $this->addressee?->getId() === $user->getId();
    }

    public function involves(?User $user): bool
    {
        return $this->isRequestedBy($user) || $this->isAddressedTo($user);
    }

    public function getFriendOf(User $user): ?User
    {
        return $this->isRequestedBy($user) ? $this->addressee : $this->requester;
    }
}
