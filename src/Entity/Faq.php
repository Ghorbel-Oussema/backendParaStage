<?php

namespace App\Entity;

use App\Repository\FaqRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FaqRepository::class)]
#[ORM\Table(name: 'faq')]
class Faq
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "text")]
    private string $question;

    #[ORM\Column(type: "text")]
    private string $reponse;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $categorie = null;

    #[ORM\Column(type: "integer")]
    private int $ordreAffichage = 0;

    #[ORM\Column(type: "boolean")]
    private bool $actif = true;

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

    public function getQuestion(): string { return $this->question; }
    public function setQuestion(string $question): self { $this->question = $question; return $this; }

    public function getReponse(): string { return $this->reponse; }
    public function setReponse(string $reponse): self { $this->reponse = $reponse; return $this; }

    public function getCategorie(): ?string { return $this->categorie; }
    public function setCategorie(?string $categorie): self { $this->categorie = $categorie; return $this; }

    public function getOrdreAffichage(): int { return $this->ordreAffichage; }
    public function setOrdreAffichage(int $ordreAffichage): self { $this->ordreAffichage = $ordreAffichage; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): self { $this->actif = $actif; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function __toString(): string
    {
        return $this->question;
    }

    public function getQuestionAbregee(int $longueur = 100): string
    {
        if (strlen($this->question) <= $longueur) {
            return $this->question;
        }

        return substr($this->question, 0, $longueur) . '...';
    }

    public function getReponseAbregee(int $longueur = 150): string
    {
        $reponse = strip_tags($this->reponse);
        if (strlen($reponse) <= $longueur) {
            return $reponse;
        }

        return substr($reponse, 0, $longueur) . '...';
    }

    public function getCategorieLibelle(): string
    {
        return $this->categorie ?? 'Général';
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }

    public function getUpdatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->updatedAt->format($format);
    }

    public function isRecent(): bool
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);
        return $interval->days < 7; // Considéré comme récent si créé il y a moins de 7 jours
    }

    public function getNombreMotsQuestion(): int
    {
        return str_word_count($this->question);
    }

    public function getNombreMotsReponse(): int
    {
        return str_word_count(strip_tags($this->reponse));
    }

    public function getTempsLecture(): int
    {
        $mots = $this->getNombreMotsReponse();
        return (int) ceil($mots / 200); // 200 mots par minute
    }

    public function hasCategorie(): bool
    {
        return $this->categorie !== null && $this->categorie !== '';
    }
}