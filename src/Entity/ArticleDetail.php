<?php

namespace App\Entity;

use App\Repository\ArticleDetailRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\Ignore;

#[ORM\Entity(repositoryClass: ArticleDetailRepository::class)]
class ArticleDetail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Article::class, inversedBy: "articleDetails")]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    #[Ignore]
    private ?Article $article = null;


    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $couleur = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $taille = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $sexe = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $format = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $formeGalenique = null;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private float $prix;

    #[ORM\Column(type: "decimal", precision: 10, scale: 2, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?float $prixBarre = null;

    #[ORM\Column(type: "decimal", precision: 5, scale: 2, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?float $tva = null;

    #[ORM\Column(type: "integer")]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private int $stock = 0;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['sous_categorie:read', 'article:read'])]
    private ?string $codeBarre = null;

    #[ORM\OneToMany(targetEntity: ArticleImage::class, mappedBy: "articleDetail")]
    #[Groups(['sous_categorie:read', 'article:read'])]  // ✅ inclure les images
    private Collection $images;

    public function __construct()
    {
        $this->images = new ArrayCollection();
    }

    /** @return Collection|ArticleImage[] */
    public function getImages(): Collection
    {
        return $this->images;
    }
    // ===== Getters & Setters =====

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticle(): ?Article
    {
        return $this->article;
    }
    public function setArticle(?Article $article): self
    {
        $this->article = $article;
        return $this;
    }

    public function getCouleur(): ?string
    {
        return $this->couleur;
    }
    public function setCouleur(?string $couleur): self
    {
        $this->couleur = $couleur;
        return $this;
    }

    public function getTaille(): ?string
    {
        return $this->taille;
    }
    public function setTaille(?string $taille): self
    {
        $this->taille = $taille;
        return $this;
    }

    public function getSexe(): ?string
    {
        return $this->sexe;
    }
    public function setSexe(?string $sexe): self
    {
        $this->sexe = $sexe;
        return $this;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }
    public function setFormat(?string $format): self
    {
        $this->format = $format;
        return $this;
    }

    public function getFormeGalenique(): ?string
    {
        return $this->formeGalenique;
    }
    public function setFormeGalenique(?string $formeGalenique): self
    {
        $this->formeGalenique = $formeGalenique;
        return $this;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }
    public function setPrix(float $prix): self
    {
        $this->prix = $prix;
        return $this;
    }

    public function getPrixBarre(): ?float
    {
        return $this->prixBarre;
    }
    public function setPrixBarre(?float $prixBarre): self
    {
        $this->prixBarre = $prixBarre;
        return $this;
    }

    public function getTva(): ?float
    {
        return $this->tva;
    }
    public function setTva(?float $tva): self
    {
        $this->tva = $tva;
        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }
    public function setStock(int $stock): self
    {
        $this->stock = $stock;
        return $this;
    }

    public function getCodeBarre(): ?string
    {
        return $this->codeBarre;
    }
    public function setCodeBarre(?string $codeBarre): self
    {
        $this->codeBarre = $codeBarre;
        return $this;
    }
}
