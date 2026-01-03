<?php

namespace App\Entity;

use App\Repository\SousCategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: SousCategorieRepository::class)]
class SousCategorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private string $nom;

    #[ORM\Column(type: "text", nullable: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['article:read', 'sous_categorie:read'])]
    private ?string $image = null;

    #[ORM\OneToMany(targetEntity: Article::class, mappedBy: "sousCategorie")]
    #[Groups(['sous_categorie:read'])]
    private Collection $articles;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: "sousCategories")]
    #[Groups(['sous_categorie:read'])]
    private ?Category $categorie = null;
    public function getId(): ?int
    {
        return $this->id;
    }
    public function __construct()
    {
        $this->articles = new ArrayCollection(); // ⚠️ Initialiser la collection
    }
    // ⚠️ Ajouter le getter
    /**
     * @return Collection|Article[]
     */
    public function getArticles(): Collection
    {
        return $this->articles;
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

    public function getImage(): ?string
    {
        return $this->image;
    }
    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function getCategorie(): ?Category
    {
        return $this->categorie;
    }
    public function setCategorie(?Category $categorie): self
    {
        $this->categorie = $categorie;
        return $this;
    }
}
