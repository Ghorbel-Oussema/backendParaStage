<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Personne::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?Personne $personne = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $dateCommande;

    #[ORM\Column(type: "string", length: 20)]
    private string $statut = 'en_attente';

    #[ORM\Column(type: "decimal", precision: 10, scale: 2)]
    private string $montantTotal;

    #[ORM\Column(type: "string", length: 20)]
    private string $methodePaiement;

    #[ORM\Column(type: "text")]
    private string $adresseLivraison;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $fraisLivraison = null;

    #[ORM\Column(type: "integer")]
    private int $pointsGagnes = 0;

    #[ORM\Column(type: "integer")]
    private int $pointsUtilises = 0;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2)]
    private string $creditUtilise = '0';

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $updatedAt;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: OrderItems::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    #[ORM\ManyToOne(targetEntity: Coupon::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: "SET NULL")]
    private ?Coupon $coupon = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    private ?string $remiseCoupon = null;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->dateCommande = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }


    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItems $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCommande($this);
        }
        return $this;
    }

    public function removeItem(OrderItems $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getCommande() === $this) {
                $item->setCommande(null);
            }
        }
        return $this;
    }


    // ===== Getters & Setters =====

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPersonne(): ?Personne
    {
        return $this->personne;
    }
    public function setPersonne(?Personne $personne): self
    {
        $this->personne = $personne;
        return $this;
    }

    public function getDateCommande(): \DateTimeInterface
    {
        return $this->dateCommande;
    }
    public function setDateCommande(\DateTimeInterface $dateCommande): self
    {
        $this->dateCommande = $dateCommande;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }
    public function setStatut(string $statut): self
    {
        $this->statut = $statut;
        return $this;
    }

    public function getMontantTotal(): string
    {
        return $this->montantTotal;
    }
    public function setMontantTotal(string $montantTotal): self
    {
        $this->montantTotal = $montantTotal;
        return $this;
    }

    public function getMethodePaiement(): string
    {
        return $this->methodePaiement;
    }
    public function setMethodePaiement(string $methodePaiement): self
    {
        $this->methodePaiement = $methodePaiement;
        return $this;
    }

    public function getAdresseLivraison(): string
    {
        return $this->adresseLivraison;
    }
    public function setAdresseLivraison(string $adresseLivraison): self
    {
        $this->adresseLivraison = $adresseLivraison;
        return $this;
    }

    public function getFraisLivraison(): ?string
    {
        return $this->fraisLivraison;
    }
    public function setFraisLivraison(?string $fraisLivraison): self
    {
        $this->fraisLivraison = $fraisLivraison;
        return $this;
    }

    public function getPointsGagnes(): int
    {
        return $this->pointsGagnes;
    }
    public function setPointsGagnes(int $pointsGagnes): self
    {
        $this->pointsGagnes = $pointsGagnes;
        return $this;
    }

    public function getPointsUtilises(): int
    {
        return $this->pointsUtilises;
    }
    public function setPointsUtilises(int $pointsUtilises): self
    {
        $this->pointsUtilises = $pointsUtilises;
        return $this;
    }

    public function getCreditUtilise(): string
    {
        return $this->creditUtilise;
    }
    public function setCreditUtilise(string $creditUtilise): self
    {
        $this->creditUtilise = $creditUtilise;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }
    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): \DateTimeInterface
    {
        return $this->updatedAt;
    }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // ===== Méthodes utilitaires =====

    public function getMontantFinal(): string
    {
        $montant = (float) $this->montantTotal;

        if ($this->fraisLivraison !== null) {
            $montant += (float) $this->fraisLivraison;
        }

        // Déduire le crédit utilisé
        $montant -= (float) $this->creditUtilise;

        // S'assurer que le montant n'est pas négatif
        return (string) max(0, $montant);
    }

    public function estEnAttente(): bool
    {
        return $this->statut === 'en_attente';
    }

    public function estPayee(): bool
    {
        return $this->statut === 'payee';
    }

    public function estExpediee(): bool
    {
        return $this->statut === 'expediee';
    }

    public function estLivree(): bool
    {
        return $this->statut === 'livree';
    }

    public function estAnnulee(): bool
    {
        return $this->statut === 'annulee';
    }

    public function peutEtreAnnulee(): bool
    {
        return in_array($this->statut, ['en_attente', 'payee']);
    }

    public function getPointsNet(): int
    {
        return $this->pointsGagnes - $this->pointsUtilises;
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'en_attente' => 'En attente',
            'payee' => 'Payée',
            'expediee' => 'Expédiée',
            'livree' => 'Livrée',
            'annulee' => 'Annulée'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getMethodePaiementLibelle(): string
    {
        $methodes = [
            'carte' => 'Carte bancaire',
            'paypal' => 'PayPal',
            'cash_on_delivery' => 'Paiement à la livraison'
        ];

        return $methodes[$this->methodePaiement] ?? $this->methodePaiement;
    }
    public function getCoupon(): ?Coupon
    {
        return $this->coupon;
    }
    public function setCoupon(?Coupon $coupon): self
    {
        $this->coupon = $coupon;
        return $this;
    }

    public function getRemiseCoupon(): ?string
    {
        return $this->remiseCoupon;
    }
    public function setRemiseCoupon(?string $remiseCoupon): self
    {
        $this->remiseCoupon = $remiseCoupon;
        return $this;
    }
}
