<?php

namespace App\Facade;

use App\Entity\Article;
use App\Entity\ArticleDetail;
use App\Entity\SousCategorie;
use App\Entity\Marque;
use App\Factory\ArticleFactory;
use App\Repository\ArticleRepository;
use App\Repository\SousCategorieRepository;
use App\Repository\MarqueRepository;
use App\Service\RedisService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class ArticleFacade
{
    private const CACHE_KEY = 'articles_all';
    private string $projectDir;

    public function __construct(
        private ArticleFactory $articleFactory,
        private ArticleRepository $articleRepository,
        private SousCategorieRepository $sousCategorieRepository,
        private MarqueRepository $marqueRepository,
        private RedisService $redisService,
        private EntityManagerInterface $entityManager,
        ParameterBagInterface $params
    ) {
        $this->projectDir = $params->get('kernel.project_dir');
    }

    public function getAllArticles(): array
    {
        // ⚠️ si tu renvoies des entités, évite ton cache JSON maison
        $articles = $this->articleRepository->findAllPublishedGraph();
        return ['data' => $articles, 'source' => 'database'];
    }

    public function getArticleById(int $id): ?Article
    {
        return $this->articleRepository->findGraphById($id);
    }


    public function getArticleByUgs(string $ugs): ?Article
    {
        return $this->articleRepository->findByUgs($ugs);
    }

    public function createArticle(array $data, ?UploadedFile $imageFile = null): Article
    {
        // Validation des relations
        if (empty($data['sous_categorie_id'])) {
            throw new \InvalidArgumentException('Sous-catégorie ID est requis');
        }
        if (empty($data['marque_id'])) {
            throw new \InvalidArgumentException('Marque ID est requis');
        }

        $sousCategorie = $this->sousCategorieRepository->find($data['sous_categorie_id']);
        $marque = $this->marqueRepository->find($data['marque_id']);

        if (!$sousCategorie) {
            throw new \InvalidArgumentException('Sous-catégorie non trouvée');
        }
        if (!$marque) {
            throw new \InvalidArgumentException('Marque non trouvée');
        }

        // Gestion de l'image
        $imagePath = null;
        if ($imageFile) {
            $imagePath = $this->handleImageUpload($imageFile);
        }

        $article = $this->articleFactory->createFromArray(
            array_merge($data, ['imagePrincipale' => $imagePath]),
            $sousCategorie,
            $marque
        );

        $this->articleRepository->save($article);
        $this->invalidateCache();

        return $article;
    }

    public function updateArticle(Article $article, array $data, ?UploadedFile $imageFile = null): Article
    {
        if (isset($data['nom'])) {
            $article->setNom($data['nom']);
        }

        if (isset($data['ugs'])) {
            $article->setUgs($data['ugs']);
        }

        if (array_key_exists('description', $data)) {
            $article->setDescription($data['description'] !== '' ? $data['description'] : null);
        }

        if (isset($data['estPublie'])) {
            $article->setEstPublie((bool)$data['estPublie']);
        }

        if (isset($data['estEmballageDefectueux'])) {
            $article->setEstEmballageDefectueux((bool)$data['estEmballageDefectueux']);
        }

        if (isset($data['datePeremption'])) {
            $article->setDatePeremption(
                $data['datePeremption'] ? new \DateTime($data['datePeremption']) : null
            );
        }

        // Mise à jour des relations
        if (!empty($data['sous_categorie_id'])) {
            $sousCategorie = $this->sousCategorieRepository->find($data['sous_categorie_id']);
            if ($sousCategorie) {
                $article->setSousCategorie($sousCategorie);
            }
        }

        if (!empty($data['marque_id'])) {
            $marque = $this->marqueRepository->find($data['marque_id']);
            if ($marque) {
                $article->setMarque($marque);
            }
        }

        // Gestion de l'image
        if ($imageFile) {
            $this->deleteImage($article->getImagePrincipale());
            $imagePath = $this->handleImageUpload($imageFile);
            $article->setImagePrincipale($imagePath);
        }

        if (!empty($data['image_base64'])) {
            $this->deleteImage($article->getImagePrincipale());
            $imagePath = $this->handleBase64Image($data['image_base64'], $data['image_name'] ?? 'article.png');
            $article->setImagePrincipale($imagePath);
        }

        $this->articleRepository->save($article);
        $this->invalidateCache();

        return $article;
    }

    public function deleteArticle(Article $article): void
    {
        $this->deleteImage($article->getImagePrincipale());
        $this->articleRepository->remove($article);
        $this->invalidateCache();
    }

    public function searchArticles(string $searchTerm): array
    {
        return $this->articleRepository->search($searchTerm);
    }

    public function getArticlesBySousCategorie(int $sousCategorieId): array
    {
        return $this->articleRepository->findBySousCategorie($sousCategorieId);
    }

    public function getArticlesByMarque(int $marqueId): array
    {
        return $this->articleRepository->findByMarque($marqueId);
    }

    private function handleImageUpload(UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $newFilename = $safeFilename . '_' . uniqid() . '.' . $extension;

        $uploadDir = $this->projectDir . '/public/uploads';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file->move($uploadDir, $newFilename);

        return '/uploads' . $newFilename;
    }

    private function handleBase64Image(string $base64, string $filename): string
    {
        $decoded = base64_decode($base64);
        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64 image');
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'png';
        $newFilename = $safeFilename . '_' . uniqid() . '.' . $extension;

        $uploadDir = $this->projectDir . '/public/uploads/articles';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        file_put_contents($uploadDir . '/' . $newFilename, $decoded);

        return '/uploads/articles/' . $newFilename;
    }

    private function deleteImage(?string $imagePath): void
    {
        if ($imagePath) {
            $fullPath = $this->projectDir . '/public' . $imagePath;
            if (file_exists($fullPath) && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    private function invalidateCache(): void
    {
        $this->redisService->delete(self::CACHE_KEY);
    }
    public function getArticleFullById(int $id): ?Article
    {
        return $this->articleRepository->findGraphById($id);
    }


    // ArticleFacade.php
    public function formatArticle(Article $article): array
    {
        return [
            'id' => $article->getId(),
            'nom' => $article->getNom(),
            'ugs' => $article->getUgs(),
            'description' => $article->getDescription(),
            'imagePrincipale' => $article->getImagePrincipale(),
            'estPublie' => $article->isEstPublie(),
            'estEmballageDefectueux' => $article->isEstEmballageDefectueux(),
            'datePeremption' => $article->getDatePeremption()?->format('Y-m-d'),
            'createdAt' => $article->getCreatedAt()->format('Y-m-d H:i:s'),
            'sousCategorie' => $article->getSousCategorie()
                ? ['id' => $article->getSousCategorie()->getId(), 'nom' => $article->getSousCategorie()->getNom()]
                : null,
            'marque' => $article->getMarque()
                ? ['id' => $article->getMarque()->getId(), 'nom' => $article->getMarque()->getNom(), 'slug' => $article->getMarque()->getSlug()]
                : null,
            // ✅ détails + images
            'articleDetails' => array_map(function ($d) {
                return [
                    'id' => $d->getId(),
                    'couleur' => $d->getCouleur(),
                    'taille' => $d->getTaille(),
                    'sexe' => $d->getSexe(),
                    'format' => $d->getFormat(),
                    'formeGalenique' => $d->getFormeGalenique(),
                    'prix' => (float)$d->getPrix(),
                    'prixBarre' => $d->getPrixBarre() !== null ? (float)$d->getPrixBarre() : null,
                    'tva' => $d->getTva() !== null ? (float)$d->getTva() : null,
                    'stock' => $d->getStock(),
                    'codeBarre' => $d->getCodeBarre(),
                    'images' => array_map(fn($img) => [
                        'id' => $img->getId(),
                        'url' => $img->getUrl(),
                        'position' => $img->getPosition(),
                    ], $d->getImages()->toArray()),
                ];
            }, $article->getArticleDetails()->toArray()),
        ];
    }


    public function formatArticleDetail(ArticleDetail $d): array
    {
        return [
            'id' => $d->getId(),
            'couleur' => $d->getCouleur(),
            'taille' => $d->getTaille(),
            'sexe' => $d->getSexe(),
            'format' => $d->getFormat(),
            'formeGalenique' => $d->getFormeGalenique(),
            'prix' => (float)$d->getPrix(),
            'prixBarre' => $d->getPrixBarre() !== null ? (float)$d->getPrixBarre() : null,
            'tva' => $d->getTva() !== null ? (float)$d->getTva() : null,
            'stock' => $d->getStock(),
            'codeBarre' => $d->getCodeBarre(),
            'images' => array_map(
                fn($img) => [
                    'id' => $img->getId(),
                    'url' => $img->getUrl(),
                    'position' => $img->getPosition(),
                ],
                $d->getImages()->toArray()
            ),
        ];
    }
}
