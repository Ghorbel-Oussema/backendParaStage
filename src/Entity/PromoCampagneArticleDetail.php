<?php

namespace App\Entity;

use App\Repository\PromoCampagneArticleDetailRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PromoCampagneArticleDetailRepository::class)]
class PromoCampagneArticleDetail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PromoCampagne::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?PromoCampagne $promoCampagne = null;

    #[ORM\ManyToOne(targetEntity: ArticleDetail::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?ArticleDetail $articleDetail = null;

    #[ORM\Column(type: "decimal", precision: 5, scale: 2, nullable: true)]
    private ?string $remisePercent = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $prixPromo = null;

    #[ORM\Column(type: "integer", nullable: true)]
    private ?int $stockAlloue = null;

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

    public function getPromoCampagne(): ?PromoCampagne { return $this->promoCampagne; }
    public function setPromoCampagne(?PromoCampagne $promoCampagne): self { $this->promoCampagne = $promoCampagne; return $this; }

    public function getArticleDetail(): ?ArticleDetail { return $this->articleDetail; }
    public function setArticleDetail(?ArticleDetail $articleDetail): self { $this->articleDetail = $articleDetail; return $this; }

    public function getRemisePercent(): ?string { return $this->remisePercent; }
    public function setRemisePercent(?string $remisePercent): self { $this->remisePercent = $remisePercent; return $this; }

    public function getPrixPromo(): ?string { return $this->prixPromo; }
    public function setPrixPromo(?string $prixPromo): self { $this->prixPromo = $prixPromo; return $this; }

    public function getStockAlloue(): ?int { return $this->stockAlloue; }
    public function setStockAlloue(?int $stockAlloue): self { $this->stockAlloue = $stockAlloue; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function getPrixOriginal(): ?string
    {
        return $this->articleDetail?->getPrix();
    }

    public function getPrixFinal(): ?string
    {
        if ($this->prixPromo !== null) {
            return $this->prixPromo;
        }

        if ($this->remisePercent !== null && $this->articleDetail !== null) {
            $prixOriginal = $this->articleDetail->getPrix();
            if ($prixOriginal !== null) {
                $remise = ($prixOriginal * $this->remisePercent) / 100;
                return (string)($prixOriginal - $remise);
            }
        }

        return $this->articleDetail?->getPrix();
    }

    public function getEconomie(): ?string
    {
        $prixOriginal = $this->getPrixOriginal();
        $prixFinal = $this->getPrixFinal();

        if ($prixOriginal !== null && $prixFinal !== null && $prixOriginal > $prixFinal) {
            return (string)($prixOriginal - $prixFinal);
        }

        return null;
    }

    public function getPourcentageEconomie(): ?string
    {
        $prixOriginal = $this->getPrixOriginal();
        $prixFinal = $this->getPrixFinal();

        if ($prixOriginal !== null && $prixFinal !== null && $prixOriginal > 0 && $prixOriginal > $prixFinal) {
            $economie = $prixOriginal - $prixFinal;
            return (string)(($economie / $prixOriginal) * 100);
        }

        return null;
    }
}