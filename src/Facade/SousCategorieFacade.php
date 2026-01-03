<?php

namespace App\Facade;

use App\Entity\SousCategorie;
use App\Entity\Category;
use App\Factory\SousCategorieFactory;
use App\Repository\SousCategorieRepository;
use App\Repository\CategoryRepository;
use App\Service\RedisService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class SousCategorieFacade
{
    private const CACHE_KEY = 'sous_categories_all';
    private string $projectDir;

    public function __construct(
        private SousCategorieFactory $sousCategorieFactory,
        private SousCategorieRepository $sousCategorieRepository,
        private CategoryRepository $categoryRepository,
        private RedisService $redisService,
        private EntityManagerInterface $entityManager,
        ParameterBagInterface $params
    ) {
        $this->projectDir = $params->get('kernel.project_dir');
    }

    public function getAllSousCategories(): array
    {
        $cached = $this->redisService->get(self::CACHE_KEY);

        if ($cached) {
            return ['data' => $cached, 'source' => 'cache'];
        }

        $sousCategories = $this->sousCategorieRepository->findAllWithCategory();
        $formatted = array_map(fn($sc) => $this->formatSousCategorie($sc), $sousCategories);

        $this->redisService->set(self::CACHE_KEY, $formatted, 3600);

        return ['data' => $formatted, 'source' => 'database'];
    }

    public function getSousCategorieById(int $id): ?SousCategorie
    {
        return $this->sousCategorieRepository->findGraphById($id);
    }


    public function createSousCategorie(array $data, ?UploadedFile $imageFile = null): SousCategorie
    {
        if (empty($data['categorie_id'])) {
            throw new \InvalidArgumentException('Category ID is required');
        }

        $categorie = $this->categoryRepository->find($data['categorie_id']);
        if (!$categorie) {
            throw new \InvalidArgumentException('Category not found');
        }

        $imagePath = null;
        if ($imageFile) {
            $imagePath = $this->handleImageUpload($imageFile);
        }

        $sousCategorie = $this->sousCategorieFactory->create(
            $data['nom'],
            $categorie,
            $data['description'] ?? null,
            $imagePath
        );

        $this->sousCategorieRepository->save($sousCategorie);
        $this->invalidateCache();

        return $sousCategorie;
    }

    public function updateSousCategorie(SousCategorie $sousCategorie, array $data, ?UploadedFile $imageFile = null): SousCategorie
    {
        if (isset($data['nom'])) {
            $sousCategorie->setNom($data['nom']);
        }

        if (array_key_exists('description', $data)) {
            $sousCategorie->setDescription($data['description'] !== '' ? $data['description'] : null);
        }

        if (!empty($data['categorie_id'])) {
            $categorie = $this->categoryRepository->find($data['categorie_id']);
            if (!$categorie) {
                throw new \InvalidArgumentException('Category not found');
            }
            $sousCategorie->setCategorie($categorie);
        }

        if ($imageFile) {
            $this->deleteImage($sousCategorie->getImage());
            $imagePath = $this->handleImageUpload($imageFile);
            $sousCategorie->setImage($imagePath);
        }

        if (!empty($data['image_base64'])) {
            $this->deleteImage($sousCategorie->getImage());
            $imagePath = $this->handleBase64Image($data['image_base64'], $data['image_name'] ?? 'image.png');
            $sousCategorie->setImage($imagePath);
        }

        $this->sousCategorieRepository->save($sousCategorie);
        $this->invalidateCache();

        return $sousCategorie;
    }

    public function deleteSousCategorie(SousCategorie $sousCategorie): void
    {
        $this->deleteImage($sousCategorie->getImage());
        $this->sousCategorieRepository->remove($sousCategorie);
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

    private function formatSousCategorie(SousCategorie $sousCategorie): array
    {
        return [
            'id' => $sousCategorie->getId(),
            'nom' => $sousCategorie->getNom(),
            'description' => $sousCategorie->getDescription(),
            'image' => $sousCategorie->getImage(),
            'categorie' => $sousCategorie->getCategorie() ? [
                'id' => $sousCategorie->getCategorie()->getId(),
                'nom' => $sousCategorie->getCategorie()->getNom(),
                'image' => $sousCategorie->getCategorie()->getImage(),
                'description' => $sousCategorie->getCategorie()->getDescription()
            ] : null
        ];
    }
}
