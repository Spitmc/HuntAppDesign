<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_DESIGNER')"),
        new Get(security: "is_granted('ROLE_DESIGNER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Put(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['team:read']],
    denormalizationContext: ['groups' => ['team:write']]
)]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Groups(['team:read', 'team:write'])]
    #[Assert\NotBlank(message: 'Le nom de l\'équipe est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 80,
        minMessage: 'Le nom doit faire au moins 3 caractères.',
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $teamName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $teamDescription = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $teamCreatedAt = null;

    /**
     * @var Collection<int, BelongTo>
     */
    #[ORM\OneToMany(targetEntity: BelongTo::class, mappedBy: 'team')]
    #[Groups(['team:read', 'team:write'])]
    private Collection $belongTos;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'team')]
    #[Groups(['team:read', 'team:write'])]
    private Collection $messages;

    /**
     * @var Collection<int, Hunt>
     */
    #[ORM\OneToMany(targetEntity: Hunt::class, mappedBy: 'team')]
    #[Groups(['team:read'])]
    private Collection $hunts;

    public function __construct()
    {
        $this->belongTos = new ArrayCollection();
        $this->messages = new ArrayCollection();
        $this->hunts = new ArrayCollection();
        $this->teamCreatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamName(): ?string
    {
        return $this->teamName;
    }

    public function setTeamName(string $teamName): static
    {
        $this->teamName = $teamName;

        return $this;
    }

    public function getTeamDescription(): ?string
    {
        return $this->teamDescription;
    }

    public function setTeamDescription(?string $teamDescription): static
    {
        $this->teamDescription = $teamDescription;

        return $this;
    }

    public function getTeamCreatedAt(): ?\DateTimeImmutable
    {
        return $this->teamCreatedAt;
    }

    public function setTeamCreatedAt(\DateTimeImmutable $teamCreatedAt): static
    {
        $this->teamCreatedAt = $teamCreatedAt;

        return $this;
    }

    /**
     * @return Collection<int, BelongTo>
     */
    public function getBelongTos(): Collection
    {
        return $this->belongTos;
    }

    public function addBelongTo(BelongTo $belongTo): static
    {
        if (!$this->belongTos->contains($belongTo)) {
            $this->belongTos->add($belongTo);
            $belongTo->setTeam($this);
        }

        return $this;
    }

    public function removeBelongTo(BelongTo $belongTo): static
    {
        if ($this->belongTos->removeElement($belongTo)) {
            // set the owning side to null (unless already changed)
            if ($belongTo->getTeam() === $this) {
                $belongTo->setTeam(null);
            }
        }

        return $this;
    }

    public function hasMember(?User $user): bool
    {
        return null !== $this->findBelongTo($user);
    }

    /**
     * Returns the membership linking the given user to this team, or null if they are not a member.
     */
    public function findBelongTo(?User $user): ?BelongTo
    {
        if (null === $user) {
            return null;
        }

        foreach ($this->belongTos as $belongTo) {
            $member = $belongTo->getUserRelation();
            if (null !== $member && ($member === $user || (null !== $member->getId() && $member->getId() === $user->getId()))) {
                return $belongTo;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): static
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setTeam($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getTeam() === $this) {
                $message->setTeam(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Hunt>
     */
    public function getHunts(): Collection
    {
        return $this->hunts;
    }

    public function addHunt(Hunt $hunt): static
    {
        if (!$this->hunts->contains($hunt)) {
            $this->hunts->add($hunt);
            $hunt->setTeam($this);
        }

        return $this;
    }

    public function removeHunt(Hunt $hunt): static
    {
        if ($this->hunts->removeElement($hunt)) {
            // set the owning side to null (unless already changed)
            if ($hunt->getTeam() === $this) {
                $hunt->setTeam(null);
            }
        }

        return $this;
    }
}
