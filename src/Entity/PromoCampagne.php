<?php

namespace App\Entity;

use App\Repository\PromoCampagneRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PromoCampagneRepository::class)]
class PromoCampagne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 50)]
    private string $type;

    #[ORM\Column(length: 255)]
    private string $titre;

    #[ORM\Column(type: "text", nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: "boolean")]
    private bool $actif = false;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $debutAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $finAt;

    #[ORM\Column(type: "time", nullable: true)]
    private ?\DateTimeInterface $heureDebut = null;

    #[ORM\Column(type: "time", nullable: true)]
    private ?\DateTimeInterface $heureFin = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): self { $this->actif = $actif; return $this; }

    public function getDebutAt(): \DateTimeInterface { return $this->debutAt; }
    public function setDebutAt(\DateTimeInterface $debutAt): self { $this->debutAt = $debutAt; return $this; }

    public function getFinAt(): \DateTimeInterface { return $this->finAt; }
    public function setFinAt(\DateTimeInterface $finAt): self { $this->finAt = $finAt; return $this; }

    public function getHeureDebut(): ?\DateTimeInterface { return $this->heureDebut; }
    public function setHeureDebut(?\DateTimeInterface $heureDebut): self { $this->heureDebut = $heureDebut; return $this; }

    public function getHeureFin(): ?\DateTimeInterface { return $this->heureFin; }
    public function setHeureFin(?\DateTimeInterface $heureFin): self { $this->heureFin = $heureFin; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function estEnCours(): bool
    {
        $now = new \DateTime();
        return $this->actif && 
               $this->debutAt <= $now && 
               $this->finAt >= $now;
    }

    public function estAVenir(): bool
    {
        $now = new \DateTime();
        return $this->actif && $this->debutAt > $now;
    }

    public function estTerminee(): bool
    {
        $now = new \DateTime();
        return $this->finAt < $now;
    }
}