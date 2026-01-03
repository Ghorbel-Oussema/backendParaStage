<?php

namespace App\Facade;

use App\Entity\Category;
use App\Factory\CategoryFactory;
use App\Repository\CategoryRepository;
use App\Service\RedisService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class CategoryFacade
{
    private const CACHE_KEY = 'categories_all';

    public function __construct(
        private CategoryFactory $categoryFactory,
        private CategoryRepository $categoryRepository,
        private RedisService $redisService,
        private EntityManagerInterface $entityManager,
        private string $projectDir
    ) {}

    public function getAllCategories(): array
    {
        // Vérifier le cache
        $cached = $this->redisService->get(self::CACHE_KEY);
        if ($cached) {
            return ['data' => $cached, 'source' => 'cache'];
        }

        // Récupérer toutes les catégories avec relations
        $categories = $this->categoryRepository->findAllWithRelations();

        // Forcer le chargement de toutes les relations pour éviter le lazy loading
        foreach ($categories as $category) {
            $category->getSousCategories()->toArray(); // Charge les sous-catégories
            foreach ($category->getSousCategories() as $sc) {
                $sc->getArticles()->toArray(); // Charge les articles
                foreach ($sc->getArticles() as $article) {
                    $article->getArticleDetails()->toArray(); // Charge les détails
                    foreach ($article->getArticleDetails() as $detail) {
                        $detail->getImages()->toArray(); // Charge les images
                    }
                }
            }
        }

        // Formater les catégories avec toutes les relations
        $formatted = array_map(fn($c) => $this->formatCategory($c), $categories);

        // Mettre en cache le résultat
        $this->redisService->set(self::CACHE_KEY, $formatted, 3600);

        return ['data' => $formatted, 'source' => 'database'];
    }


    public function getCategoryById(int $id): ?array
    {
        // Récupérer la catégorie avec ses relations
        $category = $this->categoryRepository->find($id);
        if (!$category) {
            return null;
        }

        // Forcer le chargement des relations pour éviter le lazy loading
        $category->getSousCategories()->toArray();
        foreach ($category->getSousCategories() as $sc) {
            $sc->getArticles()->toArray();
            foreach ($sc->getArticles() as $article) {
                $article->getArticleDetails()->toArray();
                foreach ($article->getArticleDetails() as $detail) {
                    $detail->getImages()->toArray();
                }
            }
        }

        // Formater la catégorie pour le frontend
        return $this->formatCategory($category);
    }


    public function createCategory(array $data, ?UploadedFile $imageFile = null): Category
    {
        // Gérer l'upload d'image
        $imagePath = null;
        if ($imageFile) {
            $imagePath = $this->handleImageUpload($imageFile);
        }

        $category = $this->categoryFactory->create(
            $data['nom'],
            $data['description'] ?? null,
            $imagePath
        );

        $this->categoryRepository->save($category);
        $this->invalidateCache();

        return $category;
    }

    public function updateCategory(Category $category, array $data, ?UploadedFile $imageFile = null): Category
    {
        if (isset($data['nom'])) {
            $category->setNom($data['nom']);
        }

        if (array_key_exists('description', $data)) {
            $category->setDescription($data['description'] !== '' ? $data['description'] : null);
        }

        // Gérer l'upload de nouvelle image
        if ($imageFile) {
            // Supprimer l'ancienne image si elle existe
            $this->deleteImage($category->getImage());

            $imagePath = $this->handleImageUpload($imageFile);
            $category->setImage($imagePath);
        }

        // Gérer l'image base64 si fournie
        if (!empty($data['image_base64'])) {
            $this->deleteImage($category->getImage());
            $imagePath = $this->handleBase64Image($data['image_base64'], $data['image_name'] ?? 'image.png');
            $category->setImage($imagePath);
        }

        $this->categoryRepository->save($category);
        $this->invalidateCache();

        return $category;
    }
    public function findCategoryEntity(int $id): ?Category
    {
        return $this->categoryRepository->find($id);
    }


    public function getCategoryEntityById(int $id): ?Category
    {
        return $this->categoryRepository->find($id);
    }

    public function deleteCategory(Category $category): void
    {
        // Sécurise si image peut être null
        if ($category->getImage()) {
            $this->deleteImage($category->getImage());
        }

        $this->categoryRepository->remove($category);
        $this->invalidateCache();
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

        return '/uploads/' . $newFilename;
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

        $uploadDir = $this->projectDir . '/public/uploads';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        file_put_contents($uploadDir . '/' . $newFilename, $decoded);

        return '/uploads/' . $newFilename;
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

    public function formatCategory(Category $category): array
    {
        return [
            'id' => $category->getId(),
            'nom' => $category->getNom(),
            'description' => $category->getDescription(),
            'image' => $category->getImage(),
            'sousCategories' => array_map(fn($sc) => $this->formatSousCategory($sc), $category->getSousCategories()->toArray())
        ];
    }

    private function formatSousCategory($sousCategory): array
    {
        return [
            'id' => $sousCategory->getId(),
            'nom' => $sousCategory->getNom(),
            'description' => $sousCategory->getDescription(),
            'image' => $sousCategory->getImage(),
            'articles' => array_map(fn($article) => $this->formatArticle($article), $sousCategory->getArticles()->toArray())
        ];
    }

    private function formatArticle($article): array
    {
        return [
            'id' => $article->getId(),
            'nom' => $article->getNom(),
            'description' => $article->getDescription(),
            'imagePrincipale' => $article->getImagePrincipale(),
            'ugs' => $article->getUgs(),
            'estPublie' => $article->isEstPublie(),
            'datePeremption' => $article->getDatePeremption()?->format('Y-m-d'),
            'createdAt' => $article->getCreatedAt()->format('Y-m-d H:i:s'),
            'updatedAt' => $article->getUpdatedAt()->format('Y-m-d H:i:s'),
            'articleDetails' => array_map(fn($detail) => $this->formatArticleDetail($detail), $article->getArticleDetails()->toArray())
        ];
    }

    private function formatArticleDetail($detail): array
    {
        return [
            'id' => $detail->getId(),
            'couleur' => $detail->getCouleur(),
            'taille' => $detail->getTaille(),
            'sexe' => $detail->getSexe(),
            'format' => $detail->getFormat(),
            'formeGalenique' => $detail->getFormeGalenique(),
            'prix' => $detail->getPrix(),
            'prixBarre' => $detail->getPrixBarre(),
            'tva' => $detail->getTva(),
            'stock' => $detail->getStock(),
            'codeBarre' => $detail->getCodeBarre(),
            'images' => array_map(fn($img) => ['id' => $img->getId(), 'url' => $img->getUrl(), 'position' => $img->getPosition()], $detail->getImages()->toArray())
        ];
    }
}
