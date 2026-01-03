<?php

namespace App\Entity;

use App\Repository\ArticleRetourRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ArticleRetourRepository::class)]
#[ORM\Table(name: 'retour_produit')]
class ArticleRetour
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: OrderItems::class)]
    #[ORM\JoinColumn(name: 'commande_detail_id', referencedColumnName: 'id', nullable: false, onDelete: "CASCADE")]
    private ?OrderItems $commandeDetail = null;

    #[ORM\Column(type: "text")]
    private string $raison;

    #[ORM\Column(type: "string", length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $dateDemande;

    #[ORM\Column(type: "datetime", nullable: true)]
    private ?\DateTimeInterface $dateTraitement = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $montantRembourse = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $updatedAt;

    public function __construct()
    {
        $this->dateDemande = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getCommandeDetail(): ?OrderItems { return $this->commandeDetail; }
    public function setCommandeDetail(?OrderItems $commandeDetail): self { $this->commandeDetail = $commandeDetail; return $this; }

    public function getRaison(): string { return $this->raison; }
    public function setRaison(string $raison): self { $this->raison = $raison; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getDateDemande(): \DateTimeInterface { return $this->dateDemande; }
    public function setDateDemande(\DateTimeInterface $dateDemande): self { $this->dateDemande = $dateDemande; return $this; }

    public function getDateTraitement(): ?\DateTimeInterface { return $this->dateTraitement; }
    public function setDateTraitement(?\DateTimeInterface $dateTraitement): self { $this->dateTraitement = $dateTraitement; return $this; }

    public function getMontantRembourse(): ?string { return $this->montantRembourse; }
    public function setMontantRembourse(?string $montantRembourse): self { $this->montantRembourse = $montantRembourse; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function isEnAttente(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function isApprouve(): bool
    {
        return $this->statut === 'approuve';
    }

    public function isRefuse(): bool
    {
        return $this->statut === 'refuse';
    }

    public function isRembourse(): bool
    {
        return $this->statut === 'rembourse';
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'en_attente' => 'En attente',
            'approuve' => 'Approuvé',
            'refuse' => 'Refusé',
            'rembourse' => 'Remboursé'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutCouleur(): string
    {
        $couleurs = [
            'en_attente' => 'warning',
            'approuve' => 'success',
            'refuse' => 'danger',
            'rembourse' => 'info'
        ];

        return $couleurs[$this->statut] ?? 'secondary';
    }

    public function getRaisonAbregee(int $longueur = 100): string
    {
        if (strlen($this->raison) <= $longueur) {
            return $this->raison;
        }

        return substr($this->raison, 0, $longueur) . '...';
    }

    public function getDateDemandeFormatted(string $format = 'd/m/Y H:i'): string
    {
        return $this->dateDemande->format($format);
    }

    public function getDateTraitementFormatted(string $format = 'd/m/Y H:i'): string
    {
        return $this->dateTraitement ? $this->dateTraitement->format($format) : 'Non traité';
    }

    public function getDureeAttente(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->dateDemande);

        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            return $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        } elseif ($interval->h > 0) {
            return $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        } else {
            return 'Moins d\'une heure';
        }
    }

    public function getMontantRembourseFormate(): string
    {
        if ($this->montantRembourse === null) {
            return 'Non défini';
        }

        return number_format((float) $this->montantRembourse, 2, ',', ' ') . ' €';
    }

    public function getMontantMaxRemboursable(): float
    {
        return (float) $this->commandeDetail->getSousTotal();
    }

    public function getPourcentageRembourse(): ?float
    {
        if ($this->montantRembourse === null || $this->commandeDetail === null) {
            return null;
        }

        $montantMax = $this->getMontantMaxRemboursable();
        if ($montantMax > 0) {
            return round(((float) $this->montantRembourse / $montantMax) * 100, 2);
        }

        return null;
    }

    public function marquerCommeApprouve(float $montantRembourse = null): self
    {
        $this->statut = 'approuve';
        $this->dateTraitement = new \DateTimeImmutable();
        
        if ($montantRembourse !== null) {
            $this->montantRembourse = (string) $montantRembourse;
        } else {
            // Remboursement complet par défaut
            $this->montantRembourse = $this->commandeDetail->getSousTotal();
        }

        return $this;
    }

    public function marquerCommeRefuse(): self
    {
        $this->statut = 'refuse';
        $this->dateTraitement = new \DateTimeImmutable();
        return $this;
    }

    public function marquerCommeRembourse(): self
    {
        $this->statut = 'rembourse';
        $this->dateTraitement = new \DateTimeImmutable();
        return $this;
    }

    public function getNomArticle(): ?string
    {
        return $this->commandeDetail?->getNomArticle();
    }

    public function getImageArticle(): ?string
    {
        return $this->commandeDetail?->getImageArticle();
    }

    public function getQuantite(): ?int
    {
        return $this->commandeDetail?->getQuantite();
    }

    public function getPrixUnitaire(): ?string
    {
        return $this->commandeDetail?->getPrixUnitaire();
    }

    public function getSousTotal(): ?string
    {
        return $this->commandeDetail?->getSousTotal();
    }

    public function getCommande(): ?Order
    {
        return $this->commandeDetail?->getCommande();
    }

    public function __toString(): string
    {
        return 'Retour #' . $this->id . ' - ' . $this->getNomArticle();
    }
}