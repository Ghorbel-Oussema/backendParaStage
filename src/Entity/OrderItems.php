<?php

namespace App\Entity;

use App\Repository\OrderItemsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderItemsRepository::class)]
#[ORM\Table(name: 'order_items')]
class OrderItems
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'commande_id', referencedColumnName: 'id', nullable: false, onDelete: "RESTRICT")]
    private ?Order $commande = null;

    #[ORM\ManyToOne(targetEntity: ArticleDetail::class)]
    #[ORM\JoinColumn(name: 'article_detail_id', referencedColumnName: 'id', nullable: false, onDelete: "RESTRICT")]
    private ?ArticleDetail $articleDetail = null;

    #[ORM\Column(type: "integer")]
    private int $quantite;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2)]
    private string $prixUnitaire;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $remiseUnit = null;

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

    public function getCommande(): ?Order { return $this->commande; }
    public function setCommande(?Order $commande): self { $this->commande = $commande; return $this; }

    public function getArticleDetail(): ?ArticleDetail { return $this->articleDetail; }
    public function setArticleDetail(?ArticleDetail $articleDetail): self { $this->articleDetail = $articleDetail; return $this; }

    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): self { $this->quantite = $quantite; return $this; }

    public function getPrixUnitaire(): string { return $this->prixUnitaire; }
    public function setPrixUnitaire(string $prixUnitaire): self { $this->prixUnitaire = $prixUnitaire; return $this; }

    public function getRemiseUnit(): ?string { return $this->remiseUnit; }
    public function setRemiseUnit(?string $remiseUnit): self { $this->remiseUnit = $remiseUnit; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function getPrixUnitaireAvantRemise(): string
    {
        if ($this->remiseUnit !== null) {
            return (string) ((float) $this->prixUnitaire + (float) $this->remiseUnit);
        }
        return $this->prixUnitaire;
    }

    public function getMontantRemiseTotal(): string
    {
        if ($this->remiseUnit !== null) {
            return (string) ((float) $this->remiseUnit * $this->quantite);
        }
        return '0';
    }

    public function getSousTotal(): string
    {
        return (string) ((float) $this->prixUnitaire * $this->quantite);
    }

    public function getSousTotalAvantRemise(): string
    {
        $prixAvantRemise = (float) $this->getPrixUnitaireAvantRemise();
        return (string) ($prixAvantRemise * $this->quantite);
    }

    public function getPourcentageRemise(): ?string
    {
        if ($this->remiseUnit !== null && $this->remiseUnit > 0) {
            $prixAvantRemise = (float) $this->getPrixUnitaireAvantRemise();
            if ($prixAvantRemise > 0) {
                $pourcentage = ((float) $this->remiseUnit / $prixAvantRemise) * 100;
                return (string) round($pourcentage, 2);
            }
        }
        return null;
    }

    public function getEconomieTotal(): string
    {
        return $this->getMontantRemiseTotal();
    }

    public function getNomArticle(): ?string
    {
        return $this->articleDetail?->getArticle()?->getNom();
    }

    public function getImageArticle(): ?string
    {
        return $this->articleDetail?->getArticle()?->getImagePrincipale();
    }

    public function getUGS(): ?string
    {
        return $this->articleDetail?->getArticle()?->getUgs();
    }

    // Méthode pour obtenir les caractéristiques combinées de l'article détail
    public function getCaracteristiquesCombinees(): ?string
    {
        $caracteristiques = [];
        
        if ($this->articleDetail?->getCouleur()) {
            $caracteristiques[] = 'Couleur: ' . $this->articleDetail->getCouleur();
        }
        
        if ($this->articleDetail?->getTaille()) {
            $caracteristiques[] = 'Taille: ' . $this->articleDetail->getTaille();
        }
        
        if ($this->articleDetail?->getSexe()) {
            $caracteristiques[] = 'Sexe: ' . $this->articleDetail->getSexe();
        }
        
        if ($this->articleDetail?->getFormat()) {
            $caracteristiques[] = 'Format: ' . $this->articleDetail->getFormat();
        }
        
        if ($this->articleDetail?->getFormeGalenique()) {
            $caracteristiques[] = 'Forme: ' . $this->articleDetail->getFormeGalenique();
        }

        return empty($caracteristiques) ? null : implode(', ', $caracteristiques);
    }

    // Méthode pour obtenir le prix TVA incluse
    public function getPrixUnitaireTTC(): ?string
    {
        $prixHT = (float) $this->prixUnitaire;
        $tva = $this->articleDetail?->getTva() ?? 0;
        
        if ($tva > 0) {
            $prixTTC = $prixHT * (1 + ($tva / 100));
            return (string) round($prixTTC, 2);
        }
        
        return $this->prixUnitaire;
    }
}