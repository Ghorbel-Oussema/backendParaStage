<?php

namespace App\Controller;

use App\Facade\ArticleFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Serializer\Context\Normalizer\ObjectNormalizerContextBuilder;

#[Route('/api/articles')]
class ArticleController extends AbstractController
{
    public function __construct(
        private ArticleFacade $articleFacade,
        private SerializerInterface $serializer
    ) {}


    #[Route('', name: 'article_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $start = microtime(true);
        $result = $this->articleFacade->getAllArticles();
        $duration = round((microtime(true) - $start) * 1000, 2);

        $json = $this->serializer->serialize([
            'duration_ms' => $duration,
            'source' => $result['source'],
            'data' => $result['data'],   // tableau d'entités Article
        ], 'json', ['groups' => ['article:read']]);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/{id}', name: 'article_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $article = $this->articleFacade->getArticleById($id);
        if (!$article) {
            return $this->json(['error' => 'Article non trouvé'], 404);
        }

        $json = $this->serializer->serialize($article, 'json', ['groups' => ['article:read']]);
        return new JsonResponse($json, 200, [], true);
    }


    #[Route('/ugs/{ugs}', name: 'article_show_by_ugs', methods: ['GET'])]
    public function showByUgs(string $ugs): JsonResponse
    {
        $article = $this->articleFacade->getArticleByUgs($ugs);

        if (!$article) {
            return $this->json(['error' => 'Article non trouvé'], 404);
        }

        // Sérialiser avec les groupes
        $jsonContent = $this->serializer->serialize($article, 'json', [
            'groups' => ['article:read']
        ]);

        return new JsonResponse($jsonContent, 200, [], true);
    }

    #[Route('', name: 'article_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        try {
            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('imagePrincipale');

            // Log des données reçues pour debug
            error_log('Données reçues: ' . print_r($data, true));
            if ($imageFile) {
                error_log('Fichier image reçu: ' . $imageFile->getClientOriginalName());
            }

            $article = $this->articleFacade->createArticle($data, $imageFile);

            // Sérialiser avec les groupes
            $jsonContent = $this->serializer->serialize($article, 'json', [
                'groups' => ['article:read']
            ]);

            return new JsonResponse($jsonContent, 201, [], true);
        } catch (\InvalidArgumentException $e) {
            error_log('Erreur validation: ' . $e->getMessage());
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            // Log l'erreur complète pour debug
            error_log('Erreur création article: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return $this->json(['error' => 'Erreur lors de la création', 'details' => $e->getMessage()], 500);
        }
    }

    #[Route('/{id}', name: 'article_update', methods: ['PUT', 'PATCH','POST'])]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $article = $this->articleFacade->getArticleById($id);

            if (!$article) {
                return $this->json(['error' => 'Article non trouvé'], 404);
            }

            $data = $this->extractRequestData($request);
            $imageFile = $request->files->get('imagePrincipale');

            $updatedArticle = $this->articleFacade->updateArticle($article, $data, $imageFile);

            // Sérialiser avec les groupes
            $jsonContent = $this->serializer->serialize($updatedArticle, 'json', [
                'groups' => ['article:read']
            ]);

            return new JsonResponse($jsonContent, 200, [], true);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de la mise à jour'], 500);
        }
    }

    #[Route('/{id}', name: 'article_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $article = $this->articleFacade->getArticleById($id);

        if (!$article) {
            return $this->json(['error' => 'Article non trouvé'], 404);
        }

        $this->articleFacade->deleteArticle($article);

        return $this->json(['message' => 'Article supprimé avec succès']);
    }

    #[Route('/search', name: 'article_search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $searchTerm = $request->query->get('q', '');
        $articles = $this->articleFacade->searchArticles($searchTerm);

        // Sérialiser avec les groupes
        $jsonContent = $this->serializer->serialize([
            'data' => $articles,
            'searchTerm' => $searchTerm
        ], 'json', [
            'groups' => ['article:read']
        ]);

        return new JsonResponse($jsonContent, 200, [], true);
    }

    #[Route('/sous-categorie/{id}', name: 'article_by_sous_categorie', methods: ['GET'])]
    public function bySousCategorie(int $id): JsonResponse
    {
        $articles = $this->articleFacade->getArticlesBySousCategorie($id);

        // Sérialiser avec les groupes
        $jsonContent = $this->serializer->serialize([
            'data' => $articles
        ], 'json', [
            'groups' => ['article:read']
        ]);

        return new JsonResponse($jsonContent, 200, [], true);
    }

    #[Route('/marque/{id}', name: 'article_by_marque', methods: ['GET'])]
    public function byMarque(int $id): JsonResponse
    {
        $articles = $this->articleFacade->getArticlesByMarque($id);

        // Sérialiser avec les groupes
        $jsonContent = $this->serializer->serialize($articles, 'json', [
            'groups' => ['article:read']
        ]);

        return new JsonResponse([
            'data' => json_decode($jsonContent, true)
        ]);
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
