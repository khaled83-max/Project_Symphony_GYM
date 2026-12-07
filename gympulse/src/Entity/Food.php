<?php

namespace App\Entity;

use App\Repository\FoodRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FoodRepository::class)]
#[ORM\Table(name: 'foods')]
#[UniqueEntity(fields: ['name'], message: 'A food item with this name already exists.')]
class Food
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Food name is required.')]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $name = null;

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

    #[ORM\Column]
    #[Assert\NotNull(message: 'Serving size is required.')]
    #[Assert\Positive(message: 'Serving size must be greater than zero.')]
    private ?int $servingG = 100;

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(message: 'Category is required.')]
    #[Assert\Length(max: 60)]
    private ?string $category = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, CalorieLog>
     */
    #[ORM\OneToMany(targetEntity: CalorieLog::class, mappedBy: 'food')]
    private Collection $calorieLogs;

    public function __construct()
    {
        $this->calorieLogs = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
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

    public function getServingG(): ?int
    {
        return $this->servingG;
    }

    public function setServingG(int $servingG): static
    {
        $this->servingG = $servingG;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;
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

    /**
     * @return Collection<int, CalorieLog>
     */
    public function getCalorieLogs(): Collection
    {
        return $this->calorieLogs;
    }

    public function addCalorieLog(CalorieLog $calorieLog): static
    {
        if (!$this->calorieLogs->contains($calorieLog)) {
            $this->calorieLogs->add($calorieLog);
            $calorieLog->setFood($this);
        }
        return $this;
    }

    public function removeCalorieLog(CalorieLog $calorieLog): static
    {
        if ($this->calorieLogs->removeElement($calorieLog)) {
            if ($calorieLog->getFood() === $this) {
                $calorieLog->setFood(null);
            }
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? 'Food #' . $this->id;
    }
}