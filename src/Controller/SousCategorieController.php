<?php

namespace App\Controller;

use App\Facade\SousCategorieFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/souscategories')]
class SousCategorieController extends AbstractController
{
    public function __construct(private SousCategorieFacade $sousCategorieFacade) {}

    #[Route('', name: 'sous_categorie_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $start = microtime(true);

        $result = $this->sousCategorieFacade->getAllSousCategories();
        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => $result['source'],
            'data' => $result['data']
        ]);
    }

    #[Route('/{id}', name: 'sous_categorie_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $sc = $this->sousCategorieFacade->getSousCategorieById($id);
        if (!$sc) {
            return $this->json(['error' => 'Sous-catégorie non trouvée'], 404);
        }

        return $this->json($sc, 200, [], ['groups' => ['sous_categorie:read']]);
    }


   /* #[Route('', name: 'sous_categorie_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        try {
            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('image');

            $sousCategorie = $this->sousCategorieFacade->createSousCategorie($data, $imageFile);

            return $this->json($sousCategorie, 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de la création'], 500);
        }
    }*/
        #[Route('', name: 'sous_categorie_store', methods: ['POST'])]
public function store(Request $request): JsonResponse
{
    try {
        $data = $this->extractRequestData($request);
        $imageFile = $request->files->get('image');

        $sc = $this->sousCategorieFacade->createSousCategorie($data, $imageFile);

        return $this->json($sc, 201, [], ['groups' => ['sous_categorie:read']]);
    } catch (\InvalidArgumentException $e) {
        return $this->json(['error' => $e->getMessage()], 400);
    } catch (\Throwable $e) {
        // en dev : remonter le message pour comprendre
        return $this->json(['error' => 'Erreur lors de la création', 'detail' => $e->getMessage()], 500);
    }
}


    #[Route('/{id}', name: 'sous_categorie_update', methods: ['PUT', 'PATCH', 'POST'])]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $sousCategorie = $this->sousCategorieFacade->getSousCategorieById($id);

            if (!$sousCategorie) {
                return $this->json(['error' => 'Sous-catégorie non trouvée'], 404);
            }

            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('image');

            $updatedSousCategorie = $this->sousCategorieFacade->updateSousCategorie($sousCategorie, $data, $imageFile);

            return $this->json($updatedSousCategorie, 201, [], ['groups' => ['sous_categorie:read']]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['Erreur lors de la mise à jour'=> $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'sous_categorie_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $sousCategorie = $this->sousCategorieFacade->getSousCategorieById($id);

        if (!$sousCategorie) {
            return $this->json(['error' => 'Sous-catégorie non trouvée'], 404);
        }

        $this->sousCategorieFacade->deleteSousCategorie($sousCategorie);

        return $this->json(['message' => 'Sous-catégorie supprimée avec succès']);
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
