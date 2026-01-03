<?php

namespace App\Entity;

use App\Repository\ArticleAvisRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ArticleAvisRepository::class)]
#[ORM\Table(name: 'avis_produit')]
class ArticleAvis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Personne::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?Personne $personne = null;

    #[ORM\ManyToOne(targetEntity: Article::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?Article $article = null;

    #[ORM\Column(type: "integer")]
    private int $note;

    #[ORM\Column(type: "text", nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "string", length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(type: "boolean")]
    private bool $verifiedPurchase = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getPersonne(): ?Personne { return $this->personne; }
    public function setPersonne(?Personne $personne): self { $this->personne = $personne; return $this; }

    public function getArticle(): ?Article { return $this->article; }
    public function setArticle(?Article $article): self { $this->article = $article; return $this; }

    public function getNote(): int { return $this->note; }
    public function setNote(int $note): self { $this->note = $note; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): self { $this->commentaire = $commentaire; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function isVerifiedPurchase(): bool { return $this->verifiedPurchase; }
    public function setVerifiedPurchase(bool $verifiedPurchase): self { $this->verifiedPurchase = $verifiedPurchase; return $this; }

    // ===== Méthodes utilitaires =====

    public function isPublie(): bool
    {
        return $this->statut === 'publie';
    }

    public function isEnAttente(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function isRefuse(): bool
    {
        return $this->statut === 'refuse';
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'publie' => 'Publié',
            'en_attente' => 'En attente',
            'refuse' => 'Refusé'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getNoteEtoiles(): string
    {
        return str_repeat('★', $this->note) . str_repeat('☆', 5 - $this->note);
    }

    public function getAbregeCommentaire(int $longueur = 100): string
    {
        if ($this->commentaire === null) {
            return '';
        }

        if (strlen($this->commentaire) <= $longueur) {
            return $this->commentaire;
        }

        return substr($this->commentaire, 0, $longueur) . '...';
    }

    public function getNomPersonne(): ?string
    {
        // Utilisation des getters existants dans Personne
        if ($this->personne === null) {
            return null;
        }
        
        $nomComplet = trim($this->personne->getFirstname() . ' ' . $this->personne->getName());
        return $nomComplet !== '' ? $nomComplet : $this->personne->getEmail();
    }

    public function getNomArticle(): ?string
    {
        return $this->article?->getNom();
    }

    public function peutEtreModifie(): bool
    {
        return $this->isEnAttente();
    }

    public function peutEtreSupprime(): bool
    {
        return !$this->isPublie();
    }

    // Méthode pour obtenir les initiales de la personne
    public function getInitialesPersonne(): ?string
    {
        if ($this->personne === null) {
            return null;
        }
        
        $initiales = '';
        if ($this->personne->getFirstname()) {
            $initiales .= substr($this->personne->getFirstname(), 0, 1);
        }
        if ($this->personne->getName()) {
            $initiales .= substr($this->personne->getName(), 0, 1);
        }
        
        return $initiales !== '' ? strtoupper($initiales) : substr($this->personne->getEmail(), 0, 2);
    }

    // Méthode pour vérifier si l'avis a un commentaire
    public function hasCommentaire(): bool
    {
        return $this->commentaire !== null && $this->commentaire !== '';
    }

    // Méthode pour obtenir la date formatée
    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }
}