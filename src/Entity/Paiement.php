<?php

namespace App\Entity;

use App\Repository\PaiementRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[ORM\Table(name: 'paiement')]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private ?Order $commande = null;

    #[ORM\Column(type: "string", length: 20)]
    private string $methode;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $referenceTransaction = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2)]
    private string $montant;

    #[ORM\Column(type: "string", length: 10)]
    private string $devise = 'TND';

    #[ORM\Column(type: "string", length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $datePaiement;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $updatedAt;

    public function __construct()
    {
        $this->datePaiement = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getCommande(): ?Order { return $this->commande; }
    public function setCommande(?Order $commande): self { $this->commande = $commande; return $this; }

    public function getMethode(): string { return $this->methode; }
    public function setMethode(string $methode): self { $this->methode = $methode; return $this; }

    public function getReferenceTransaction(): ?string { return $this->referenceTransaction; }
    public function setReferenceTransaction(?string $referenceTransaction): self { $this->referenceTransaction = $referenceTransaction; return $this; }

    public function getMontant(): string { return $this->montant; }
    public function setMontant(string $montant): self { $this->montant = $montant; return $this; }

    public function getDevise(): string { return $this->devise; }
    public function setDevise(string $devise): self { $this->devise = $devise; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getDatePaiement(): \DateTimeInterface { return $this->datePaiement; }
    public function setDatePaiement(\DateTimeInterface $datePaiement): self { $this->datePaiement = $datePaiement; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function getMethodeLibelle(): string
    {
        $methodes = [
            'carte' => 'Carte bancaire',
            'paypal' => 'PayPal',
            'especes' => 'Espèces',
            'autre' => 'Autre méthode'
        ];

        return $methodes[$this->methode] ?? $this->methode;
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'en_attente' => 'En attente',
            'valide' => 'Validé',
            'echoue' => 'Échoué',
            'rembourse' => 'Remboursé'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutCouleur(): string
    {
        $couleurs = [
            'en_attente' => 'warning',
            'valide' => 'success',
            'echoue' => 'danger',
            'rembourse' => 'info'
        ];

        return $couleurs[$this->statut] ?? 'secondary';
    }

    public function isEnAttente(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function isValide(): bool
    {
        return $this->statut === 'valide';
    }

    public function isEchoue(): bool
    {
        return $this->statut === 'echoue';
    }

    public function isRembourse(): bool
    {
        return $this->statut === 'rembourse';
    }

    public function getMontantFormate(): string
    {
        return number_format((float) $this->montant, 2, ',', ' ') . ' ' . $this->devise;
    }

    public function getDatePaiementFormatted(string $format = 'd/m/Y H:i'): string
    {
        return $this->datePaiement->format($format);
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y H:i'): string
    {
        return $this->createdAt->format($format);
    }

    public function getDureeDepuisPaiement(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->datePaiement);

        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            return $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        } elseif ($interval->h > 0) {
            return $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        } elseif ($interval->i > 0) {
            return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
        } else {
            return 'À l\'instant';
        }
    }

    public function marquerCommeValide(): self
    {
        $this->statut = 'valide';
        $this->datePaiement = new \DateTimeImmutable();
        return $this;
    }

    public function marquerCommeEchoue(): self
    {
        $this->statut = 'echoue';
        return $this;
    }

    public function marquerCommeRembourse(): self
    {
        $this->statut = 'rembourse';
        return $this;
    }

    public function hasReferenceTransaction(): bool
    {
        return $this->referenceTransaction !== null && $this->referenceTransaction !== '';
    }

    public function isPaiementEnLigne(): bool
    {
        return in_array($this->methode, ['carte', 'paypal']);
    }

    public function isPaiementPhysique(): bool
    {
        return in_array($this->methode, ['especes', 'autre']);
    }

    public function getMontantEnDevise(float $tauxChange = 1.0): float
    {
        return (float) $this->montant * $tauxChange;
    }

    public function __toString(): string
    {
        return $this->referenceTransaction ?? 'Paiement #' . $this->id;
    }
}