<?php

namespace App\Controller;

use App\Entity\Category;
use App\Facade\CategoryFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    public function __construct(private CategoryFacade $categoryFacade) {}

    #[Route('', name: 'category_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $start = microtime(true);

        $result = $this->categoryFacade->getAllCategories();
        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => $result['source'],
            'data' => $result['data']
        ], 200, [], ['groups' => ['article:read', 'sous_categorie:read']]);
    }


    #[Route('/{id}', name: 'category_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $category = $this->categoryFacade->getCategoryById($id);

        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }

        return $this->json($category, 200, [], ['groups' => 'category_read']);
    }

    #[Route('', name: 'category_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        try {
            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('image');

            $category = $this->categoryFacade->createCategory($data, $imageFile);

            return $this->json($category, 201);
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Error creating category',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    #[Route('/{id}', name: 'category_update', methods: ['PUT', 'PATCH', 'POST'])]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $category = $this->categoryFacade->findCategoryEntity($id); // 👈 entité Category

            if (!$category) {
                return $this->json(['error' => 'Category not found'], 404);
            }

            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('image');

            $updatedCategory = $this->categoryFacade->updateCategory($category, $data, $imageFile);
            return $this->json($this->categoryFacade->formatCategory($updatedCategory));
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Error updating category',
                'message' => $e->getMessage()
            ], 400);
        }
    }


    // App\Controller\CategoryController.php
    #[Route('/{id}', name: 'category_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $category = $this->categoryFacade->getCategoryEntityById($id); // << entité

        if (!$category) {
            return $this->json(['error' => 'Category not found'], 404);
        }

        $this->categoryFacade->deleteCategory($category);

        return $this->json(['message' => 'Category deleted successfully']);
    }


    private function extractRequestData(Request $request): array
    {
        $data = [];
        $contentType = $request->headers->get('Content-Type', '');

        // JSON data
        if (str_contains($contentType, 'application/json')) {
            $jsonData = json_decode($request->getContent(), true);
            if (is_array($jsonData)) {
                $data = $jsonData;
            }
        }

        // Form data
        return array_merge($data, $request->request->all());
    }
}
