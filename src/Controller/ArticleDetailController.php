<?php

namespace App\Controller;

use App\Facade\ArticleDetailFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/article-details')]
class ArticleDetailController extends AbstractController
{
    public function __construct(
        private ArticleDetailFacade $articleDetailFacade,
        private SerializerInterface $serializer
    ) {}

    #[Route('', name: 'article_detail_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $details = $this->articleDetailFacade->getInStockDetails();

        $formattedDetails = array_map(
            fn($detail) => $this->articleDetailFacade->formatArticleDetail($detail),
            $details
        );

        return $this->json([
            'data' => $formattedDetails
        ]);
    }

    #[Route('/{id}', name: 'article_detail_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $articleDetail = $this->articleDetailFacade->getArticleDetailById($id);

        if (!$articleDetail) {
            return $this->json(['error' => 'Détail article non trouvé'], 404);
        }

        $formattedDetail = $this->articleDetailFacade->formatArticleDetail($articleDetail);

        return $this->json([
            'data' => $formattedDetail
        ]);
    }

    #[Route('/article/{articleId}', name: 'article_detail_by_article', methods: ['GET'])]
    public function getByArticle(int $articleId): JsonResponse
    {
        $details = $this->articleDetailFacade->getDetailsByArticle($articleId);

        $formattedDetails = array_map(
            fn($detail) => $this->articleDetailFacade->formatArticleDetail($detail),
            $details
        );

        return $this->json([
            'data' => $formattedDetails,
            'article_id' => $articleId
        ]);
    }

    #[Route('/filter', name: 'article_detail_filter', methods: ['GET'])]
    public function filter(Request $request): JsonResponse
    {
        $filters = $request->query->all();

        $details = $this->articleDetailFacade->getDetailsByFilters($filters);

        $formattedDetails = array_map(
            fn($detail) => $this->articleDetailFacade->formatArticleDetail($detail),
            $details
        );

        return $this->json([
            'data' => $formattedDetails,
            'filters' => $filters
        ]);
    }

    #[Route('', name: 'article_detail_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        try {
            // 1) Récupérer les champs texte (article_id, prix, ... )
            $data = $this->extractRequestData($request);

            // 2) Si multipart/form-data -> traiter les fichiers images
            if (str_contains((string) $request->headers->get('Content-Type'), 'multipart/form-data')) {
                /** @var UploadedFile[] $files */
                $files = $request->files->get('images', []);       // images[0], images[1], ...
                $positions = $request->request->all('positions');  // positions[0], positions[1], ...

                $imagesPayload = [];

                foreach ($files as $idx => $file) {
                    if (!$file instanceof UploadedFile) {
                        continue;
                    }

                    // méthode à ajouter dans ArticleDetailFacade (voir plus bas)
                    $url = $this->articleDetailFacade->uploadDetailImage($file);

                    $imagesPayload[] = [
                        'url' => $url,
                        'position' => isset($positions[$idx]) ? (int) $positions[$idx] : null,
                    ];
                }

                // on injecte ça dans $data pour que createArticleDetail() fasse son job
                if (!empty($imagesPayload)) {
                    $data['images'] = $imagesPayload;
                }
            }

            // 3) Création du détail (avec images si présentes)
            $articleDetail = $this->articleDetailFacade->createArticleDetail($data);
            $formattedDetail = $this->articleDetailFacade->formatArticleDetail($articleDetail);

            return $this->json([
                'message' => 'Détail article créé avec succès',
                'data'    => $formattedDetail,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json([
                'error'   => 'Erreur lors de la création',
                'details' => $e->getMessage()
            ], 500);
        }
    }


    #[Route('/{id}', name: 'article_detail_update', methods: ['PUT', 'PATCH', 'POST'])]
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $articleDetail = $this->articleDetailFacade->getArticleDetailById($id);

            if (!$articleDetail) {
                return $this->json(['error' => 'Détail article non trouvé'], 404);
            }

            $data = $this->extractRequestData($request);

            // Traitement des fichiers si multipart/form-data
            if (str_contains((string) $request->headers->get('Content-Type'), 'multipart/form-data')) {
                /** @var UploadedFile[] $files */
                $files = $request->files->get('images', []);
                $positions = $request->request->all('positions');

                $imagesPayload = [];

                foreach ($files as $idx => $file) {
                    if (!$file instanceof UploadedFile) {
                        continue;
                    }

                    $url = $this->articleDetailFacade->uploadDetailImage($file);

                    $imagesPayload[] = [
                        'url' => $url,
                        'position' => isset($positions[$idx]) ? (int) $positions[$idx] : null,
                    ];
                }

                // Si le client envoie un tableau images => on remplace tout
                if (!empty($imagesPayload)) {
                    $data['images'] = $imagesPayload;
                }
            }

            $updatedDetail = $this->articleDetailFacade->updateArticleDetail($articleDetail, $data);
            $formattedDetail = $this->articleDetailFacade->formatArticleDetail($updatedDetail);

            return $this->json([
                'message' => 'Détail article mis à jour avec succès',
                'data'    => $formattedDetail,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de la mise à jour'], 500);
        }
    }


    #[Route('/{id}', name: 'article_detail_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $articleDetail = $this->articleDetailFacade->getArticleDetailById($id);

        if (!$articleDetail) {
            return $this->json(['error' => 'Détail article non trouvé'], 404);
        }

        $this->articleDetailFacade->deleteArticleDetail($articleDetail);

        return $this->json(['message' => 'Détail article supprimé avec succès']);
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
