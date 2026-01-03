<?php

namespace App\Controller;

use App\Facade\MarqueFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/marques')]
class MarqueController extends AbstractController
{
    public function __construct(private MarqueFacade $marqueFacade) {}

    #[Route('', name: 'marque_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $start = microtime(true);
        
        $result = $this->marqueFacade->getAllMarques();
        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => $result['source'],
            'data' => $result['data']
        ]);
    }

    #[Route('/{id}', name: 'marque_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $marque = $this->marqueFacade->getMarqueById($id);
        
        if (!$marque) {
            return $this->json(['error' => 'Marque non trouvée'], 404);
        }

        return $this->json($marque);
    }

    #[Route('/slug/{slug}', name: 'marque_show_by_slug', methods: ['GET'])]
    public function showBySlug(string $slug): JsonResponse
    {
        $marque = $this->marqueFacade->getMarqueBySlug($slug);
        
        if (!$marque) {
            return $this->json(['error' => 'Marque non trouvée'], 404);
        }

        return $this->json($marque);
    }

    #[Route('', name: 'marque_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        try {
            $data = $this->extractRequestData($request);
            $logoFile = $request->files->get('logo');

            $marque = $this->marqueFacade->createMarque($data, $logoFile);

            return $this->json($marque, 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de la création'], 500);
        }
    }

    #[Route('/{id}', name: 'marque_update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $marque = $this->marqueFacade->getMarqueById($id);
            
            if (!$marque) {
                return $this->json(['error' => 'Marque non trouvée'], 404);
            }

            $data = $this->extractRequestData($request);
            $logoFile = $request->files->get('logo');

            $updatedMarque = $this->marqueFacade->updateMarque($marque, $data, $logoFile);

            return $this->json($updatedMarque);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de la mise à jour'], 500);
        }
    }

    #[Route('/{id}', name: 'marque_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $marque = $this->marqueFacade->getMarqueById($id);
        
        if (!$marque) {
            return $this->json(['error' => 'Marque non trouvée'], 404);
        }

        $this->marqueFacade->deleteMarque($marque);

        return $this->json(['message' => 'Marque supprimée avec succès']);
    }

    private function extractRequestData(Request $request): array
    {
        $data = [];
        $contentType = $request->headers->get('Content-Type', '');

        if (str_contains($contentType, 'application/json')) {
            $jsonData = json_decode($request->getContent(), true);
            if (is_array($jsonData)) {
                $data = $jsonData;
            }
        }

        return array_merge($data, $request->request->all());
    }
}