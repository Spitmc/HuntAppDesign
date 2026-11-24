<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\riddleTypeEnum;
use App\Repository\RiddleRepository;
use App\Service\ImageDataUri;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: RiddleRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_DESIGNER')"),
        new Get(security: "is_granted('ROLE_DESIGNER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['riddle:read']],
    denormalizationContext: ['groups' => ['riddle:write']]
)]
class Riddle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['riddle:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le titre de l\'énigme est obligatoire.')]
    #[Assert\Length(max: 120, maxMessage: 'Le titre de l\'énigme ne peut pas dépasser {{ limit }} caractères.')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?string $riddleTitle = null;

    #[ORM\Column(length: 255)]
    #[Groups(['riddle:read', 'riddle:write'])]
    #[Assert\NotBlank(message: 'L\'énoncé de l\'énigme est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'L\'énoncé de l\'énigme ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $riddleStatement = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'L\'indice ne peut pas dépasser {{ limit }} caractères.')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?string $riddleHint = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Le nombre de points ne peut pas être négatif.')]
    #[Assert\NotNull(message: 'Le nombre de points est obligatoire.')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?int $riddlePoints = null;

    #[ORM\Column(type: Types::BLOB, nullable: true)]
    #[Groups(['riddle:write'])]
    private mixed $riddleImage = null;

    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255, maxMessage: 'La réponse attendue ne peut pas dépasser {{ limit }} caractères.')]
    #[Groups(['riddle:write'])]
    private ?string $expectedAnswer = '';

    #[ORM\Column(nullable: true)]
    #[Assert\Range(notInRangeMessage: 'La marge de tolérance doit être comprise entre {{ min }} et {{ max }} mètres.', min: 5, max: 500)]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?int $toleranceRadiusMeters = null;

    #[ORM\Column]
    #[Assert\Positive(message: 'La durée estimée de l\'énigme doit être supérieure à 0.')]
    #[Assert\NotBlank(message: 'La durée estimée de l\'énigme est obligatoire.')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?int $riddleEstimatedMinutes = null;

    /**
     * @var Collection<int, IncludeTo>
     */
    #[ORM\OneToMany(targetEntity: IncludeTo::class, mappedBy: 'riddle', cascade: ['remove'])]
    private Collection $includeTos;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'riddle', cascade: ['remove'])]
    private Collection $steps;

    #[ORM\Column(type: 'string', enumType: riddleTypeEnum::class)]
    #[Assert\NotNull(message: 'Le type d\'énigme est obligatoire.')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?riddleTypeEnum $riddleType = null;

    #[ORM\ManyToOne(inversedBy: 'riddles')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?Location $location = null;

    #[ORM\ManyToOne(inversedBy: 'riddles')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    #[Groups(['riddle:read', 'riddle:write'])]
    private ?Hunt $hunt = null;

    /**
     * @var Collection<int, Choice>
     */
    #[ORM\OneToMany(targetEntity: Choice::class, mappedBy: 'riddle', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['choicePosition' => 'ASC'])]
    #[Assert\Valid]
    #[Groups(['riddle:read'])]
    private Collection $choices;

    public function __construct()
    {
        $this->includeTos = new ArrayCollection();
        $this->steps = new ArrayCollection();
        $this->choices = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRiddleTitle(): ?string
    {
        return $this->riddleTitle;
    }

    public function setRiddleTitle(string $riddleTitle): static
    {
        $this->riddleTitle = $riddleTitle;

        return $this;
    }

    public function getRiddleStatement(): ?string
    {
        return $this->riddleStatement;
    }

    public function setRiddleStatement(string $riddleStatement): static
    {
        $this->riddleStatement = $riddleStatement;

        return $this;
    }

    public function getRiddleHint(): ?string
    {
        return $this->riddleHint;
    }

    public function setRiddleHint(?string $riddleHint): static
    {
        $this->riddleHint = $riddleHint;

        return $this;
    }

    public function getRiddlePoints(): ?int
    {
        return $this->riddlePoints;
    }

    public function setRiddlePoints(int $riddlePoints): static
    {
        $this->riddlePoints = $riddlePoints;

        return $this;
    }

    public function getRiddleImage(): mixed
    {
        return $this->riddleImage;
    }

    public function setRiddleImage(mixed $riddleImage): static
    {
        $this->riddleImage = $riddleImage;

        return $this;
    }

    #[Groups(['riddle:read'])]
    public function getRiddleImageDataUri(): ?string
    {
        return ImageDataUri::fromBlob($this->riddleImage);
    }

    public function getExpectedAnswer(): ?string
    {
        return $this->expectedAnswer;
    }

    public function setExpectedAnswer(string $expectedAnswer): static
    {
        $this->expectedAnswer = $expectedAnswer;

        return $this;
    }

    #[Assert\Callback]
    public function validateByType(ExecutionContextInterface $context): void
    {
        $needsAnswer = riddleTypeEnum::RIDDLE_TYPE_TEXT === $this->riddleType;
        if ($needsAnswer && '' === trim((string) $this->expectedAnswer)) {
            $context->buildViolation('La réponse attendue est obligatoire.')
                ->atPath('expectedAnswer')->addViolation();
        }

        if (riddleTypeEnum::RIDDLE_TYPE_GPS === $this->riddleType && null === $this->location) {
            $context->buildViolation('Choisissez un lieu pour une énigme GPS.')
                ->atPath('location')->addViolation();
        }
        if (riddleTypeEnum::RIDDLE_TYPE_GPS === $this->riddleType && null === $this->toleranceRadiusMeters) {
            $context->buildViolation('Veuillez saisir la marge de tolérance en mètres.')
                ->atPath('toleranceRadiusMeters')->addViolation();
        }
        if (riddleTypeEnum::RIDDLE_TYPE_MCQ === $this->riddleType) {
            if ($this->choices->count() < 2) {
                $context->buildViolation('Un QCM doit avoir au moins deux réponses.')
                    ->atPath('choices')->addViolation();
            }

            $correct = $this->choices->filter(static fn (Choice $choice): bool => true === $choice->isCorrect())->count();
            if (1 !== $correct) {
                $context->buildViolation('Cochez exactement une bonne réponse.')
                    ->atPath('choices')->addViolation();
            }
        }
    }

    public function getToleranceRadiusMeters(): ?int
    {
        return $this->toleranceRadiusMeters;
    }

    public function setToleranceRadiusMeters(?int $toleranceRadiusMeters): static
    {
        $this->toleranceRadiusMeters = $toleranceRadiusMeters;

        return $this;
    }

    public function getRiddleEstimatedMinutes(): ?int
    {
        return $this->riddleEstimatedMinutes;
    }

    public function setRiddleEstimatedMinutes(int $riddleEstimatedMinutes): static
    {
        $this->riddleEstimatedMinutes = $riddleEstimatedMinutes;

        return $this;
    }

    /**
     * @return Collection<int, IncludeTo>
     */
    public function getIncludeTos(): Collection
    {
        return $this->includeTos;
    }

    public function addIncludeTo(IncludeTo $includeTo): static
    {
        if (!$this->includeTos->contains($includeTo)) {
            $this->includeTos->add($includeTo);
            $includeTo->setRiddle($this);
        }

        return $this;
    }

    public function removeIncludeTo(IncludeTo $includeTo): static
    {
        if ($this->includeTos->removeElement($includeTo)) {
            // set the owning side to null (unless already changed)
            if ($includeTo->getRiddle() === $this) {
                $includeTo->setRiddle(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Step>
     */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(Step $step): static
    {
        if (!$this->steps->contains($step)) {
            $this->steps->add($step);
            $step->setRiddle($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getRiddle() === $this) {
                $step->setRiddle(null);
            }
        }

        return $this;
    }

    public function getRiddleType(): ?riddleTypeEnum
    {
        return $this->riddleType;
    }

    public function setRiddleType(riddleTypeEnum $riddleType): static
    {
        $this->riddleType = $riddleType;

        return $this;
    }

    public function getLocation(): ?Location
    {
        return $this->location;
    }

    public function setLocation(?Location $location): static
    {
        $this->location = $location;

        return $this;
    }

    public function getHunt(): ?Hunt
    {
        return $this->hunt;
    }

    public function setHunt(?Hunt $hunt): static
    {
        $this->hunt = $hunt;

        return $this;
    }

    /**
     * @return Collection<int, Choice>
     */
    public function getChoices(): Collection
    {
        return $this->choices;
    }

    public function addChoice(Choice $choice): static
    {
        if (!$this->choices->contains($choice)) {
            $this->choices->add($choice);
            $choice->setRiddle($this);
            $this->renumberChoices();
        }

        return $this;
    }

    public function removeChoice(Choice $choice): static
    {
        if ($this->choices->removeElement($choice)) {
            // set the owning side to null (unless already changed)
            if ($choice->getRiddle() === $this) {
                $choice->setRiddle(null);
            }
            $this->renumberChoices();
        }

        return $this;
    }

    private function renumberChoices(): void
    {
        $position = 1;
        foreach ($this->choices as $choice) {
            $choice->setChoicePosition($position++);
        }
    }
}
