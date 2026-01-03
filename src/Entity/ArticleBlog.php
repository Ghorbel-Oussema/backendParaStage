<?php

namespace App\Entity;

use App\Repository\ArticleBlogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ArticleBlogRepository::class)]
#[ORM\Table(name: 'blog_article')]
class ArticleBlog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CategoryBlog::class)]
    #[ORM\JoinColumn(name: 'blog_categorie_id', referencedColumnName: 'id', nullable: false, onDelete: "RESTRICT")]
    private ?CategoryBlog $categorie = null;

    #[ORM\Column(type: "string", length: 255)]
    private string $titre;

    #[ORM\Column(type: "string", length: 255, unique: true)]
    private string $slug;

    #[ORM\Column(type: "text", nullable: true)]
    private ?string $accroche = null;

    #[ORM\Column(type: "text")]
    private string $contenu;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: "datetime", nullable: true)]
    private ?\DateTimeInterface $publieAt = null;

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

    public function getCategorie(): ?CategoryBlog { return $this->categorie; }
    public function setCategorie(?CategoryBlog $categorie): self { $this->categorie = $categorie; return $this; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): self { $this->slug = $slug; return $this; }

    public function getAccroche(): ?string { return $this->accroche; }
    public function setAccroche(?string $accroche): self { $this->accroche = $accroche; return $this; }

    public function getContenu(): string { return $this->contenu; }
    public function setContenu(string $contenu): self { $this->contenu = $contenu; return $this; }

    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): self { $this->image = $image; return $this; }

    public function getPublieAt(): ?\DateTimeInterface { return $this->publieAt; }
    public function setPublieAt(?\DateTimeInterface $publieAt): self { $this->publieAt = $publieAt; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function isPublished(): bool
    {
        return $this->publieAt !== null && $this->publieAt <= new \DateTime();
    }

    public function isScheduled(): bool
    {
        return $this->publieAt !== null && $this->publieAt > new \DateTime();
    }

    public function isDraft(): bool
    {
        return $this->publieAt === null;
    }

    public function getStatut(): string
    {
        if ($this->isPublished()) {
            return 'publie';
        }
        if ($this->isScheduled()) {
            return 'programme';
        }
        return 'brouillon';
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'publie' => 'Publié',
            'programme' => 'Programmé',
            'brouillon' => 'Brouillon'
        ];

        return $statuts[$this->getStatut()] ?? 'Inconnu';
    }

    public function getResume(int $length = 150): string
    {
        if ($this->accroche) {
            return $this->accroche;
        }

        $contenu = strip_tags($this->contenu);
        if (strlen($contenu) <= $length) {
            return $contenu;
        }

        return substr($contenu, 0, $length) . '...';
    }

    public function getTempsLecture(): int
    {
        $mots = str_word_count(strip_tags($this->contenu));
        return (int) ceil($mots / 200); // 200 mots par minute
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }

    public function getPublieAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->publieAt ? $this->publieAt->format($format) : 'Non publié';
    }

    public function generateSlug(): string
    {
        $slug = strtolower($this->titre);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }

    public function getImageUrl(): ?string
    {
        if ($this->image === null) {
            return null;
        }

        return '/uploads/blog/' . $this->image;
    }

    public function getNombreMots(): int
    {
        return str_word_count(strip_tags($this->contenu));
    }
}