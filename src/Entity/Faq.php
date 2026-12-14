<?php

namespace App\Entity;

use App\Repository\FaqRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Question / réponse de la page FAQ, rangée dans une rubrique.
 */
#[ORM\Entity(repositoryClass: FaqRepository::class)]
class Faq
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'faqs')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une rubrique.')]
    private ?FaqCategory $category = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $question = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $questionEn = null;

    // HTML (éditeur riche de l'admin)
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $answer = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $answerEn = null;

    // ordre dans la rubrique (croissant)
    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column]
    private bool $isPublished = true;

    public function __toString(): string
    {
        return (string) $this->question;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): ?FaqCategory
    {
        return $this->category;
    }

    public function setCategory(?FaqCategory $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getQuestion(): ?string
    {
        return $this->question;
    }

    public function setQuestion(?string $question): self
    {
        $this->question = $question;

        return $this;
    }

    public function getQuestionEn(): ?string
    {
        return $this->questionEn;
    }

    public function setQuestionEn(?string $questionEn): self
    {
        $this->questionEn = $questionEn;

        return $this;
    }

    public function getAnswer(): ?string
    {
        return $this->answer;
    }

    public function setAnswer(?string $answer): self
    {
        $this->answer = $answer;

        return $this;
    }

    public function getAnswerEn(): ?string
    {
        return $this->answerEn;
    }

    public function setAnswerEn(?string $answerEn): self
    {
        $this->answerEn = $answerEn;

        return $this;
    }

    // l'éditeur riche enregistre « <p>&nbsp;</p> » quand on vide le champ : considéré comme vide
    public function getAnswerFor(?string $locale): ?string
    {
        $answerEn = html_entity_decode(strip_tags((string) $this->answerEn), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        if ('en' === $locale && '' !== preg_replace('/[\s\x{00A0}]+/u', '', $answerEn)) {
            return $this->answerEn;
        }

        return $this->answer;
    }

    public function getQuestionFor(?string $locale): ?string
    {
        return 'en' === $locale ? ($this->questionEn ?: $this->question) : $this->question;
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

    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(bool $isPublished): self
    {
        $this->isPublished = $isPublished;

        return $this;
    }
}
