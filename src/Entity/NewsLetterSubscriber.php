<?php

namespace App\Entity;

use App\Repository\NewsLetterSubscriberRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Inscription en double opt-in : l'abonné n'est inscrit qu'une fois le lien du mail de confirmation cliqué
 * (confirmedAt renseigné). Les inscriptions jamais confirmées sont supprimées au bout de quelques jours.
 *
 * Pas de contrainte d'unicité sur l'email au niveau du formulaire : dire « déjà inscrit » révélerait
 * qui est abonné. Le contrôleur gère les doublons sans rien afficher de particulier.
 */
#[ORM\Entity(repositoryClass: NewsLetterSubscriberRepository::class)]
class NewsLetterSubscriber
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\Length(min: 2, max: 70)]
    private $fullname;

    #[ORM\Column(type: 'string', length: 255)]
    private $email;

    #[ORM\Column(type: 'boolean')]
    private $isRgpd = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    // null tant que l'abonné n'a pas cliqué le lien de confirmation
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFullname(): ?string
    {
        return $this->fullname;
    }

    public function setFullname(string $fullname): self
    {
        $this->fullname = $fullname;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getIsRgpd(): ?bool
    {
        return $this->isRgpd;
    }

    public function setIsRgpd(bool $isRgpd): self
    {
        $this->isRgpd = $isRgpd;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getConfirmedAt(): ?\DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    public function isConfirmed(): bool
    {
        return null !== $this->confirmedAt;
    }

    public function confirm(): self
    {
        $this->confirmedAt ??= new \DateTimeImmutable();

        return $this;
    }
}
