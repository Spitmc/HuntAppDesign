<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\rolesEnum;
use App\Repository\UserRepository;
use App\State\UserRegisterProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_USER_EMAIL', fields: ['userEmail'])]
#[UniqueEntity(fields: ['userEmail'], message: 'Cette adresse email est déjà utilisée.')]
#[UniqueEntity(fields: ['userNickname'], message: 'Ce pseudonyme est déjà pris.')]
#[ApiResource(
    operations: [
        new GetCollection(
            parameters: [
                'userNickname' => new QueryParameter(
                    filter: new PartialSearchFilter(),
                    property: 'userNickname',
                ),
            ],
        ),
        new Get(),
        new Patch(security: "is_granted('ROLE_ADMIN') or object == user"),
        new Post(
            uriTemplate: '/register',
            denormalizationContext: ['groups' => ['user:write', 'user:register']],
            security: "is_granted('PUBLIC_ACCESS')",
            validationContext: ['groups' => ['Default', 'user:register']],
            processor: UserRegisterProcessor::class
        ),
    ],
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'Vous devez renseigner une adresse email.')]
    #[Assert\Email(message: 'Cette adresse email n\'est pas valide.')]
    #[Assert\Length(
        max: 180,
        maxMessage: 'L\'adresse email ne peut pas dépasser {{ limit }} caractères.'
    )]
    #[Groups(['user:read:self', 'user:write'])]
    private ?string $userEmail = null;

    #[ORM\Column(type: 'string', enumType: rolesEnum::class)]
    #[Groups(['user:read'])]
    private rolesEnum $roles = rolesEnum::ROLE_PLAYER;
    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    #[Groups(['user:register'])]
    #[Assert\NotBlank(
        message: 'Vous devez renseigner un mot de passe.',
        groups: ['user:register']
    )]
    #[Assert\Length(
        min: 6,
        max: 4096,
        minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.',
        maxMessage: 'Le mot de passe ne peut pas dépasser {{ limit }} caractères.',
        groups: ['user:register']
    )]
    private ?string $password = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\Length(
        max: 80,
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'
    )]
    #[Assert\NotBlank(message: 'Vous devez renseigner un nom.')]
    private ?string $userLastName = null;

    #[ORM\Column(length: 80, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\Length(
        max: 80,
        maxMessage: 'Le prénom ne peut pas dépasser {{ limit }} caractères.'
    )]
    #[Assert\NotBlank(message: 'Vous devez renseigner un prénom.')]
    private ?string $userFirstName = null;

    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?\DateTimeImmutable $registeredAt = null;

    /**
     * @var Collection<int, BelongTo>
     */
    #[ORM\OneToMany(targetEntity: BelongTo::class, mappedBy: 'userRelation')]
    private Collection $belongTos;

    #[ORM\Column(length: 180, unique: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\NotBlank(message: 'Vous devez renseigner un pseudonyme.')]
    #[Assert\Length(
        max: 180,
        maxMessage: 'Le pseudonyme ne peut pas dépasser {{ limit }} caractères.'
    )]
    #[Assert\Regex(
        pattern: '/@/',
        message: 'Le pseudonyme ne peut pas contenir le caractère @.',
        match: false
    )]
    private ?string $userNickname = null;

    /**
     * @var Collection<int, BeFriend>
     */
    #[ORM\OneToMany(targetEntity: BeFriend::class, mappedBy: 'requester', orphanRemoval: true)]
    private Collection $requested;

    /**
     * @var Collection<int, BeFriend>
     */
    #[ORM\OneToMany(targetEntity: BeFriend::class, mappedBy: 'addressee', orphanRemoval: true)]
    private Collection $addressed;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'sender')]
    private Collection $messages;

    /**
     * @var Collection<int, Hunt>
     */
    #[ORM\OneToMany(targetEntity: Hunt::class, mappedBy: 'participant', cascade: ['persist'])]
    private Collection $hunts;

    /**
     * @var Collection<int, Run>
     */
    #[ORM\OneToMany(targetEntity: Run::class, mappedBy: 'player')]
    private Collection $runs;

    /**
     * @var Collection<int, PrivateMessage>
     */
    #[ORM\OneToMany(targetEntity: PrivateMessage::class, mappedBy: 'sender')]
    private Collection $privatesMessages;

    /**
     * @var Collection<int, PrivateMessage>
     */
    #[ORM\OneToMany(targetEntity: PrivateMessage::class, mappedBy: 'receiver')]
    private Collection $receivedPrivateMessages;

    public function __construct()
    {
        $this->belongTos = new ArrayCollection();
        $this->requested = new ArrayCollection();
        $this->addressed = new ArrayCollection();
        $this->messages = new ArrayCollection();
        $this->hunts = new ArrayCollection();
        $this->runs = new ArrayCollection();
        $this->privatesMessages = new ArrayCollection();
        $this->registeredAt = new \DateTimeImmutable();
        $this->receivedPrivateMessages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserEmail(): ?string
    {
        return $this->userEmail;
    }

    public function setUserEmail(string $userEmail): static
    {
        $this->userEmail = $userEmail;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->userEmail;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = [$this->roles->value];
        // Ensures a user always has at least ROLE_USER when needed
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        if (!empty($roles[0])) {
            // Conversion de la string en instance de l'Enum Roles
            $this->roles = rolesEnum::from($roles[0]);
        }

        return $this;
    }

    public function getRole(): string
    {
        return $this->roles->value;
    }

    public function setRole(string $role): static
    {
        $this->roles = rolesEnum::from($role);

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function getUserLastName(): ?string
    {
        return $this->userLastName;
    }

    public function setUserLastName(?string $userLastName): static
    {
        $this->userLastName = $userLastName;

        return $this;
    }

    public function getUserFirstName(): ?string
    {
        return $this->userFirstName;
    }

    public function setUserFirstName(?string $userFirstName): static
    {
        $this->userFirstName = $userFirstName;

        return $this;
    }

    public function getRegisteredAt(): ?\DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function setRegisteredAt(\DateTimeImmutable $registeredAt): static
    {
        $this->registeredAt = $registeredAt;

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
            $belongTo->setUserRelation($this);
        }

        return $this;
    }

    public function removeBelongTo(BelongTo $belongTo): static
    {
        if ($this->belongTos->removeElement($belongTo)) {
            // set the owning side to null (unless already changed)
            if ($belongTo->getUserRelation() === $this) {
                $belongTo->setUserRelation(null);
            }
        }

        return $this;
    }

    public function getUserNickname(): ?string
    {
        return $this->userNickname;
    }

    public function setUserNickname(string $userNickname): static
    {
        $this->userNickname = $userNickname;

        return $this;
    }

    /**
     * @return Collection<int, BeFriend>
     */
    public function getRequested(): Collection
    {
        return $this->requested;
    }

    public function addRequested(BeFriend $requested): static
    {
        if (!$this->requested->contains($requested)) {
            $this->requested->add($requested);
            $requested->setRequester($this);
        }

        return $this;
    }

    public function removeRequested(BeFriend $requested): static
    {
        if ($this->requested->removeElement($requested)) {
            // set the owning side to null (unless already changed)
            if ($requested->getRequester() === $this) {
                $requested->setRequester(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BeFriend>
     */
    public function getAddressed(): Collection
    {
        return $this->addressed;
    }

    public function addAddressed(BeFriend $addressed): static
    {
        if (!$this->addressed->contains($addressed)) {
            $this->addressed->add($addressed);
            $addressed->setAddressee($this);
        }

        return $this;
    }

    public function removeAddressed(BeFriend $addressed): static
    {
        if ($this->addressed->removeElement($addressed)) {
            // set the owning side to null (unless already changed)
            if ($addressed->getAddressee() === $this) {
                $addressed->setAddressee(null);
            }
        }

        return $this;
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
            $message->setSender($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getSender() === $this) {
                $message->setSender(null);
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
            $hunt->setParticipant($this);
        }

        return $this;
    }

    public function removeHunt(Hunt $hunt): static
    {
        if ($this->hunts->removeElement($hunt)) {
            // set the owning side to null (unless already changed)
            if ($hunt->getParticipant() === $this) {
                $hunt->setParticipant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Run>
     */
    public function getRuns(): Collection
    {
        return $this->runs;
    }

    public function addRun(Run $run): static
    {
        if (!$this->runs->contains($run)) {
            $this->runs->add($run);
            $run->setPlayer($this);
        }

        return $this;
    }

    public function removeRun(Run $run): static
    {
        if ($this->runs->removeElement($run)) {
            // set the owning side to null (unless already changed)
            if ($run->getPlayer() === $this) {
                $run->setPlayer(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PrivateMessage>
     */
    public function getPrivatesMessages(): Collection
    {
        return $this->privatesMessages;
    }

    public function addPrivatesMessage(PrivateMessage $privatesMessage): static
    {
        if (!$this->privatesMessages->contains($privatesMessage)) {
            $this->privatesMessages->add($privatesMessage);
            $privatesMessage->setSender($this);
        }

        return $this;
    }

    public function removePrivatesMessage(PrivateMessage $privatesMessage): static
    {
        if ($this->privatesMessages->removeElement($privatesMessage)) {
            // set the owning side to null (unless already changed)
            if ($privatesMessage->getSender() === $this) {
                $privatesMessage->setSender(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PrivateMessage>
     */
    public function getReceivedPrivateMessages(): Collection
    {
        return $this->receivedPrivateMessages;
    }

    public function addReceivedPrivateMessage(PrivateMessage $receivedPrivateMessage): static
    {
        if (!$this->receivedPrivateMessages->contains($receivedPrivateMessage)) {
            $this->receivedPrivateMessages->add($receivedPrivateMessage);
            $receivedPrivateMessage->setReceiver($this);
        }

        return $this;
    }

    public function removeReceivedPrivateMessage(PrivateMessage $receivedPrivateMessage): static
    {
        if ($this->receivedPrivateMessages->removeElement($receivedPrivateMessage)) {
            // set the owning side to null (unless already changed)
            if ($receivedPrivateMessage->getReceiver() === $this) {
                $receivedPrivateMessage->setReceiver(null);
            }
        }

        return $this;
    }
}
