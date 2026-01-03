<?php

namespace App\Entity;

use App\Repository\CouponRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CouponRepository::class)]
#[ORM\Table(name: 'coupon')]
class Coupon
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 50, unique: true)]
    private string $code;

    #[ORM\Column(type: "text", nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: "decimal", precision: 5, scale: 2, nullable: true)]
    private ?string $remisePercent = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $remiseFix = null;

    #[ORM\Column(type: "integer", nullable: true)]
    private ?int $plafondUtilisation = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $debutAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $finAt;

    #[ORM\Column(type: "json", nullable: true)]
    private ?array $conditionsJson = null;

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

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self { $this->code = $code; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): self { $this->description = $description; return $this; }

    public function getRemisePercent(): ?string { return $this->remisePercent; }
    public function setRemisePercent(?string $remisePercent): self { $this->remisePercent = $remisePercent; return $this; }

    public function getRemiseFix(): ?string { return $this->remiseFix; }
    public function setRemiseFix(?string $remiseFix): self { $this->remiseFix = $remiseFix; return $this; }

    public function getPlafondUtilisation(): ?int { return $this->plafondUtilisation; }
    public function setPlafondUtilisation(?int $plafondUtilisation): self { $this->plafondUtilisation = $plafondUtilisation; return $this; }

    public function getDebutAt(): \DateTimeInterface { return $this->debutAt; }
    public function setDebutAt(\DateTimeInterface $debutAt): self { $this->debutAt = $debutAt; return $this; }

    public function getFinAt(): \DateTimeInterface { return $this->finAt; }
    public function setFinAt(\DateTimeInterface $finAt): self { $this->finAt = $finAt; return $this; }

    public function getConditionsJson(): ?array { return $this->conditionsJson; }
    public function setConditionsJson(?array $conditionsJson): self { $this->conditionsJson = $conditionsJson; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function getTypeRemise(): string
    {
        if ($this->remisePercent !== null) {
            return 'percent';
        }
        if ($this->remiseFix !== null) {
            return 'fix';
        }
        return 'none';
    }

    public function getValeurRemise(): ?string
    {
        if ($this->remisePercent !== null) {
            return $this->remisePercent . '%';
        }
        if ($this->remiseFix !== null) {
            return $this->remiseFix . ' €';
        }
        return null;
    }

    public function isValide(): bool
    {
        $now = new \DateTime();
        return $this->debutAt <= $now && $this->finAt >= $now;
    }

    public function isExpire(): bool
    {
        $now = new \DateTime();
        return $this->finAt < $now;
    }

    public function isAVenir(): bool
    {
        $now = new \DateTime();
        return $this->debutAt > $now;
    }

    public function getStatut(): string
    {
        if ($this->isValide()) {
            return 'valide';
        }
        if ($this->isExpire()) {
            return 'expire';
        }
        return 'a_venir';
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'valide' => 'Valide',
            'expire' => 'Expiré',
            'a_venir' => 'À venir'
        ];

        return $statuts[$this->getStatut()] ?? 'Inconnu';
    }

    public function calculerRemise(float $montantTotal): float
    {
        if ($this->remisePercent !== null) {
            $remise = ($montantTotal * (float) $this->remisePercent) / 100;
            return (float) round($remise, 2);
        }

        if ($this->remiseFix !== null) {
            return (float) $this->remiseFix;
        }

        return 0.0;
    }

    public function getMontantApresRemise(float $montantTotal): float
    {
        $remise = $this->calculerRemise($montantTotal);
        $montantFinal = $montantTotal - $remise;
        return max(0, (float) round($montantFinal, 2));
    }

    public function getDureeValide(): ?string
    {
        if (!$this->isValide()) {
            return null;
        }

        $now = new \DateTime();
        $interval = $now->diff($this->finAt);

        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            return $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        } else {
            return 'Moins d\'un jour';
        }
    }

    public function getDebutAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->debutAt->format($format);
    }

    public function getFinAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->finAt->format($format);
    }

    public function hasConditions(): bool
    {
        return !empty($this->conditionsJson);
    }

    public function getCondition(string $key, $default = null)
    {
        return $this->conditionsJson[$key] ?? $default;
    }

    public function verifierConditions(array $donneesCommande): bool
    {
        if (empty($this->conditionsJson)) {
            return true;
        }

        // Exemple de conditions possibles dans conditions_json:
        // {
        //     "montant_minimum": 100,
        //     "categories": [1, 2, 3],
        //     "produits_exclus": [10, 20],
        //     "premiere_commande": true
        // }

        foreach ($this->conditionsJson as $condition => $valeur) {
            switch ($condition) {
                case 'montant_minimum':
                    if (($donneesCommande['montant_total'] ?? 0) < $valeur) {
                        return false;
                    }
                    break;

                case 'categories':
                    $categoriesCommande = $donneesCommande['categories'] ?? [];
                    if (empty(array_intersect($valeur, $categoriesCommande))) {
                        return false;
                    }
                    break;

                case 'premiere_commande':
                    if ($valeur && !($donneesCommande['premiere_commande'] ?? false)) {
                        return false;
                    }
                    break;

                // Ajouter d'autres conditions au besoin
            }
        }

        return true;
    }

    public function __toString(): string
    {
        return $this->code . ' - ' . $this->getValeurRemise();
    }
}