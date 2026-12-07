<?php

namespace App\Entity;

use App\Enum\MealType;
use App\Repository\CalorieLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CalorieLogRepository::class)]
#[ORM\Table(name: 'calorie_log')]
#[ORM\Index(name: 'idx_calorie_user_date', columns: ['user_id', 'logged_date'])]
class CalorieLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'calorieLogs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'User is required.')]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'calorieLogs')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Food $food = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Food name is required.')]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $foodName = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Calories are required.')]
    #[Assert\Positive(message: 'Calories must be greater than zero.')]
    private ?int $calories = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    #[Assert\NotNull(message: 'Protein is required.')]
    #[Assert\PositiveOrZero(message: 'Protein must be zero or positive.')]
    private ?string $proteinG = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    #[Assert\NotNull(message: 'Carbs are required.')]
    #[Assert\PositiveOrZero(message: 'Carbs must be zero or positive.')]
    private ?string $carbsG = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    #[Assert\NotNull(message: 'Fat is required.')]
    #[Assert\PositiveOrZero(message: 'Fat must be zero or positive.')]
    private ?string $fatG = '0.00';

    #[ORM\Column(length: 20, enumType: MealType::class)]
    #[Assert\NotNull(message: 'Meal type is required.')]
    private MealType $mealType = MealType::SNACK;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'Date is required.')]
    #[Assert\LessThanOrEqual('today', message: 'Logged date cannot be in the future.')]
    private ?\DateTimeImmutable $loggedDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->loggedDate = new \DateTimeImmutable('today');
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getFood(): ?Food
    {
        return $this->food;
    }

    public function setFood(?Food $food): static
    {
        $this->food = $food;
        return $this;
    }

    public function getFoodName(): ?string
    {
        return $this->foodName;
    }

    public function setFoodName(string $foodName): static
    {
        $this->foodName = $foodName;
        return $this;
    }

    public function getCalories(): ?int
    {
        return $this->calories;
    }

    public function setCalories(int $calories): static
    {
        $this->calories = $calories;
        return $this;
    }

    public function getProteinG(): ?string
    {
        return $this->proteinG;
    }

    public function setProteinG(string $proteinG): static
    {
        $this->proteinG = $proteinG;
        return $this;
    }

    public function getCarbsG(): ?string
    {
        return $this->carbsG;
    }

    public function setCarbsG(string $carbsG): static
    {
        $this->carbsG = $carbsG;
        return $this;
    }

    public function getFatG(): ?string
    {
        return $this->fatG;
    }

    public function setFatG(string $fatG): static
    {
        $this->fatG = $fatG;
        return $this;
    }

    public function getMealType(): MealType
    {
        return $this->mealType;
    }

    public function setMealType(MealType $mealType): static
    {
        $this->mealType = $mealType;
        return $this;
    }

    public function getLoggedDate(): ?\DateTimeImmutable
    {
        return $this->loggedDate;
    }

    public function setLoggedDate(\DateTimeImmutable $loggedDate): static
    {
        $this->loggedDate = $loggedDate;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function __toString(): string
    {
        return $this->foodName ?? 'Calorie entry #' . $this->id;
    }
}