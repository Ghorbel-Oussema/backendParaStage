<?php

namespace App\Entity;

use App\Repository\CategoryBlogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CategoryBlogRepository::class)]
#[ORM\Table(name: 'blog_categorie')]
class CategoryBlog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 255)]
    private string $nom;

    #[ORM\Column(type: "string", length: 255, unique: true)]
    private string $slug;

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

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = $nom; return $this; }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): self { $this->slug = $slug; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function __toString(): string
    {
        return $this->nom;
    }

    public function getNombreArticles(): int
    {
        // Cette méthode suppose que vous avez une relation OneToMany vers BlogArticle
        // return $this->articles->count();
        return 0; // À implémenter avec la relation
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }

    public function getUpdatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->updatedAt->format($format);
    }

    public function isNew(): bool
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);
        return $interval->days < 7; // Considéré comme nouveau si créé il y a moins de 7 jours
    }

    public function generateSlug(): string
    {
        $slug = strtolower($this->nom);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }
}