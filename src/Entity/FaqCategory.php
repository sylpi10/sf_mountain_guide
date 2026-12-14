<?php

namespace App\Entity;

use App\Repository\FaqCategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Rubrique de la page FAQ (« Réservation », « Matériel », « Météo et annulation »…), regroupant des questions.
 */
#[ORM\Entity(repositoryClass: FaqCategoryRepository::class)]
class FaqCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $nameEn = null;

    // ordre des rubriques sur la page (croissant)
    #[ORM\Column]
    private int $position = 0;

    /** @var Collection<int, Faq> */
    #[ORM\OneToMany(targetEntity: Faq::class, mappedBy: 'category')]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $faqs;

    public function __construct()
    {
        $this->faqs = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // $locale 'en' : nom anglais, ou nom FR s'il est vide
    public function getName(?string $locale = null): ?string
    {
        return 'en' === $locale ? ($this->nameEn ?: $this->name) : $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(?string $nameEn): self
    {
        $this->nameEn = $nameEn;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        $this->position = (int) $position;

        return $this;
    }

    /** @return Collection<int, Faq> */
    public function getFaqs(): Collection
    {
        return $this->faqs;
    }
}
