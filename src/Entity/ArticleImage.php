<?php

namespace App\Entity;

use App\Repository\ArticleImageRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\Ignore;

#[ORM\Entity(repositoryClass: ArticleImageRepository::class)]
#[ORM\Table(name: 'image_article')]
#[ORM\HasLifecycleCallbacks]
class ArticleImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['sous_categorie:read','article:read'])]

    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ArticleDetail::class, inversedBy: 'images')]
    #[ORM\JoinColumn(name: 'article_detail_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    #[Ignore] // si back-ref vers ArticleDetail

    private ?ArticleDetail $articleDetail = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Groups(['sous_categorie:read','article:read','article_image:read'])]

    private ?string $url = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    #[Groups(['sous_categorie:read','article:read'])]

    private ?int $position = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['sous_categorie:read','article:read'])]

    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['sous_categorie:read','article:read'])]

    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticleDetail(): ?ArticleDetail
    {
        return $this->articleDetail;
    }

    public function setArticleDetail(?ArticleDetail $articleDetail): self
    {
        $this->articleDetail = $articleDetail;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        $this->position = $position;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
