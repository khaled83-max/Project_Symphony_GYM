<?php

namespace App\Entity;

use App\Enum\ActivityCategory;
use App\Repository\ActivityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
#[ORM\Table(name: 'activities')]
#[Vich\Uploadable]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Title is required.')]
    #[Assert\Length(min: 2, max: 120)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $description = null;

    #[ORM\Column(length: 60, enumType: ActivityCategory::class)]
    #[Assert\NotNull(message: 'Category is required.')]
    private ?ActivityCategory $category = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Duration is required.')]
    #[Assert\Range(min: 10, max: 180, notInRangeMessage: 'Duration must be between {{ min }} and {{ max }} minutes.')]
    private ?int $durationMin = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Calories burned is required.')]
    #[Assert\PositiveOrZero(message: 'Calories must be zero or positive.')]
    #[Assert\LessThanOrEqual(10000, message: 'Calories must not exceed {{ compared_value }}.')]
    private ?int $caloriesBurn = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Max spots is required.')]
    #[Assert\Range(min: 1, max: 200, notInRangeMessage: 'Max spots must be between {{ min }} and {{ max }}.')]
    private ?int $maxSpots = null;

    #[ORM\ManyToOne(inversedBy: 'activities')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Assert\NotNull(message: 'Please select a trainer.')]
    private ?Trainer $trainer = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    #[Vich\UploadableField(mapping: 'activity_image', fileNameProperty: 'imageName', size: 'imageSize')]
    #[Assert\File(
        maxSize: '2M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        mimeTypesMessage: 'Please upload a valid image (JPEG, PNG, or WebP).',
        maxSizeMessage: 'Image file size must not exceed 2MB.'
    )]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
    private ?int $imageSize = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, Schedule>
     */
    #[ORM\OneToMany(targetEntity: Schedule::class, mappedBy: 'activity', orphanRemoval: true)]
    private Collection $schedules;

    public function __construct()
    {
        $this->schedules = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getCategory(): ?ActivityCategory
    {
        return $this->category;
    }

    public function setCategory(ActivityCategory $category): static
    {
        $this->category = $category;
        return $this;
    }

    public function getDurationMin(): ?int
    {
        return $this->durationMin;
    }

    public function setDurationMin(int $durationMin): static
    {
        $this->durationMin = $durationMin;
        return $this;
    }

    public function getCaloriesBurn(): ?int
    {
        return $this->caloriesBurn;
    }

    public function setCaloriesBurn(int $caloriesBurn): static
    {
        $this->caloriesBurn = $caloriesBurn;
        return $this;
    }

    public function getMaxSpots(): ?int
    {
        return $this->maxSpots;
    }

    public function setMaxSpots(int $maxSpots): static
    {
        $this->maxSpots = $maxSpots;
        return $this;
    }

    public function getTrainer(): ?Trainer
    {
        return $this->trainer;
    }

    public function setTrainer(?Trainer $trainer): static
    {
        $this->trainer = $trainer;
        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }

    public function setImageName(?string $imageName): static
    {
        $this->imageName = $imageName;
        return $this;
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImageFile(?File $imageFile = null): static
    {
        $this->imageFile = $imageFile;
        if (null !== $imageFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getImageSize(): ?int
    {
        return $this->imageSize;
    }

    public function setImageSize(?int $imageSize): static
    {
        $this->imageSize = $imageSize;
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
     * @return Collection<int, Schedule>
     */
    public function getSchedules(): Collection
    {
        return $this->schedules;
    }

    public function addSchedule(Schedule $schedule): static
    {
        if (!$this->schedules->contains($schedule)) {
            $this->schedules->add($schedule);
            $schedule->setActivity($this);
        }
        return $this;
    }

    public function removeSchedule(Schedule $schedule): static
    {
        if ($this->schedules->removeElement($schedule)) {
            if ($schedule->getActivity() === $this) {
                $schedule->setActivity(null);
            }
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->title ?? 'Activity #' . $this->id;
    }
}