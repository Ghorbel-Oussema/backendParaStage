<?php

namespace App\Facade;

use App\Entity\Marque;
use App\Factory\MarqueFactory;
use App\Repository\MarqueRepository;
use App\Service\RedisService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class MarqueFacade
{
    private const CACHE_KEY = 'marques_all';
    private string $projectDir;

    public function __construct(
        private MarqueFactory $marqueFactory,
        private MarqueRepository $marqueRepository,
        private RedisService $redisService,
        private EntityManagerInterface $entityManager,
        ParameterBagInterface $params
    ) {
        $this->projectDir = $params->get('kernel.project_dir');
    }

    public function getAllMarques(): array
    {
        $cached = $this->redisService->get(self::CACHE_KEY);
        
        if ($cached) {
            return ['data' => $cached, 'source' => 'cache'];
        }

        $marques = $this->marqueRepository->findAllOrdered();
        $formatted = array_map(fn($m) => $this->formatMarque($m), $marques);

        $this->redisService->set(self::CACHE_KEY, $formatted, 3600);

        return ['data' => $formatted, 'source' => 'database'];
    }

    public function getMarqueById(int $id): ?Marque
    {
        return $this->marqueRepository->find($id);
    }

    public function getMarqueBySlug(string $slug): ?Marque
    {
        return $this->marqueRepository->findBySlug($slug);
    }

    public function createMarque(array $data, ?UploadedFile $logoFile = null): Marque
    {
        $logoPath = null;
        if ($logoFile) {
            $logoPath = $this->handleLogoUpload($logoFile);
        }

        $marque = $this->marqueFactory->createFromArray(
            array_merge($data, ['logo' => $logoPath])
        );

        $this->marqueRepository->save($marque);
        $this->invalidateCache();

        return $marque;
    }

    public function updateMarque(Marque $marque, array $data, ?UploadedFile $logoFile = null): Marque
    {
        if (isset($data['nom'])) {
            $marque->setNom($data['nom']);
        }

        if (isset($data['slug'])) {
            $marque->setSlug($data['slug']);
        }

        if (array_key_exists('description', $data)) {
            $marque->setDescription($data['description'] !== '' ? $data['description'] : null);
        }

        if ($logoFile) {
            $this->deleteLogo($marque->getLogo());
            $logoPath = $this->handleLogoUpload($logoFile);
            $marque->setLogo($logoPath);
        }

        if (!empty($data['logo_base64'])) {
            $this->deleteLogo($marque->getLogo());
            $logoPath = $this->handleBase64Logo($data['logo_base64'], $data['logo_name'] ?? 'logo.png');
            $marque->setLogo($logoPath);
        }

        $this->marqueRepository->save($marque);
        $this->invalidateCache();

        return $marque;
    }

    public function deleteMarque(Marque $marque): void
    {
        $this->deleteLogo($marque->getLogo());
        $this->marqueRepository->remove($marque);
        $this->invalidateCache();
    }

    private function handleLogoUpload(UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $newFilename = $safeFilename . '_' . uniqid() . '.' . $extension;

        $uploadDir = $this->projectDir . '/public/uploads/marques';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file->move($uploadDir, $newFilename);

        return '/uploads/marques/' . $newFilename;
    }

    private function handleBase64Logo(string $base64, string $filename): string
    {
        $decoded = base64_decode($base64);
        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64 logo');
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($filename, PATHINFO_FILENAME));
        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'png';
        $newFilename = $safeFilename . '_' . uniqid() . '.' . $extension;

        $uploadDir = $this->projectDir . '/public/uploads/marques';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        file_put_contents($uploadDir . '/' . $newFilename, $decoded);

        return '/uploads/marques/' . $newFilename;
    }

    private function deleteLogo(?string $logoPath): void
    {
        if ($logoPath) {
            $fullPath = $this->projectDir . '/public' . $logoPath;
            if (file_exists($fullPath) && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    private function invalidateCache(): void
    {
        $this->redisService->delete(self::CACHE_KEY);
    }

    private function formatMarque(Marque $marque): array
    {
        return [
            'id' => $marque->getId(),
            'nom' => $marque->getNom(),
            'slug' => $marque->getSlug(),
            'description' => $marque->getDescription(),
            'logo' => $marque->getLogo(),
        ];
    }
}