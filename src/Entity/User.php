<?php

namespace App\Entity;

use App\Enum\rolesEnum;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_USER_EMAIL', fields: ['userEmail'])]
#[UniqueEntity(fields: ['userEmail'], message: 'Cette adresse email est déjà utilisée.')]
#[UniqueEntity(fields: ['userNickname'], message: 'Ce pseudonyme est déjà pris.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $userEmail = null;

    #[ORM\Column(type: 'string', enumType: rolesEnum::class)]
    private rolesEnum $roles = rolesEnum::ROLE_PLAYER;
    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $userLastName = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $userFirstName = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $registeredAt = null;

    /**
     * @var Collection<int, BelongTo>
     */
    #[ORM\OneToMany(targetEntity: BelongTo::class, mappedBy: 'userRelation')]
    private Collection $belongTos;

    #[ORM\Column(length: 180, unique: true)]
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

    public function __construct()
    {
        $this->belongTos = new ArrayCollection();
        $this->requested = new ArrayCollection();
        $this->addressed = new ArrayCollection();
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
        // Garantit qu'un utilisateur a au moins ROLE_USER si nécessaire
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
}
