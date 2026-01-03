<?php

namespace App\Entity;

use App\Repository\ArticleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\Ignore;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    #[Groups(['article:read', 'sous_categorie:read'])]   // ✅ visible dans /souscategories/{id}
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SousCategorie::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    #[Ignore]  // ⛔ coupe la back-ref pour éviter boucle
    private ?SousCategorie $sousCategorie = null;

    #[ORM\ManyToOne(targetEntity: Marque::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?Marque $marque = null;

    #[ORM\Column(length: 255)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private string $nom;

    #[ORM\Column(type: "text", nullable: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?string $imagePrincipale = null;

    #[ORM\Column(type: "boolean")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private bool $estPublie = true;

    #[ORM\Column(length: 255, unique: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private string $ugs;

    #[ORM\Column(type: "datetime", nullable: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?\DateTimeInterface $datePeremption = null;

    #[ORM\Column(type: "boolean")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private bool $estEmballageDefectueux = false;

    #[ORM\Column(type: "datetime")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private \DateTimeInterface $updatedAt;

    #[ORM\OneToMany(targetEntity: ArticleDetail::class, mappedBy: "article")]
    #[Groups(['sous_categorie:read','article:read'])] // ✅ inclure les détails avec l’article
    private Collection $articleDetails;

    public function __construct()
    {
        $this->articleDetails = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** @return Collection|ArticleDetail[] */
    public function getArticleDetails(): Collection { return $this->articleDetails; }

    // ===== Getters & Setters =====

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSousCategorie(): ?SousCategorie
    {
        return $this->sousCategorie;
    }
    public function setSousCategorie(?SousCategorie $sousCategorie): self
    {
        $this->sousCategorie = $sousCategorie;
        return $this;
    }

    public function getMarque(): ?Marque
    {
        return $this->marque;
    }
    public function setMarque(?Marque $marque): self
    {
        $this->marque = $marque;
        return $this;
    }

    public function getNom(): string
    {
        return $this->nom;
    }
    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getImagePrincipale(): ?string
    {
        return $this->imagePrincipale;
    }
    public function setImagePrincipale(?string $imagePrincipale): self
    {
        $this->imagePrincipale = $imagePrincipale;
        return $this;
    }

    public function isEstPublie(): bool
    {
        return $this->estPublie;
    }
    public function setEstPublie(bool $estPublie): self
    {
        $this->estPublie = $estPublie;
        return $this;
    }

    public function getUgs(): string
    {
        return $this->ugs;
    }
    public function setUgs(string $ugs): self
    {
        $this->ugs = $ugs;
        return $this;
    }

    public function getDatePeremption(): ?\DateTimeInterface
    {
        return $this->datePeremption;
    }
    public function setDatePeremption(?\DateTimeInterface $datePeremption): self
    {
        $this->datePeremption = $datePeremption;
        return $this;
    }

    public function isEstEmballageDefectueux(): bool
    {
        return $this->estEmballageDefectueux;
    }
    public function setEstEmballageDefectueux(bool $estEmballageDefectueux): self
    {
        $this->estEmballageDefectueux = $estEmballageDefectueux;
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
}
