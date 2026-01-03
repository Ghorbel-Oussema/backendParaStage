<?php

namespace App\Facade;

use App\Entity\ArticleDetail;
use App\Entity\Article;
use App\Factory\ArticleDetailFactory;
use App\Factory\ArticleImageFactory;
use App\Repository\ArticleDetailRepository;
use App\Repository\ArticleImageRepository;
use App\Repository\ArticleRepository;
use App\Entity\ArticleImage;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ArticleDetailFacade
{
    private string $projectDir;

    public function __construct(
        private ArticleDetailFactory $articleDetailFactory,
        private ArticleDetailRepository $articleDetailRepository,
        private ArticleRepository $articleRepository,
        private ArticleImageFactory $articleImageFactory,
        private ArticleImageRepository $articleImageRepository,
        ParameterBagInterface $params


    ) {

        $this->projectDir = $params->get('kernel.project_dir');
    }

    public function getArticleDetailById(int $id): ?ArticleDetail
    {
        return $this->articleDetailRepository->find($id);
    }

    public function getDetailsByArticle(int $articleId): array
    {
        return $this->articleDetailRepository->findByArticle($articleId);
    }

    public function getInStockDetails(): array
    {
        return $this->articleDetailRepository->findInStock();
    }

    public function getDetailsByFilters(array $filters): array
    {
        return $this->articleDetailRepository->findByCaracteristiques($filters);
    }

    public function createArticleDetail(array $data): ArticleDetail
    {
        if (empty($data['article_id'])) {
            throw new \InvalidArgumentException('Article ID est requis');
        }

        if (!isset($data['prix'])) {
            throw new \InvalidArgumentException('Prix est requis');
        }

        $article = $this->articleRepository->find($data['article_id']);
        if (!$article) {
            throw new \InvalidArgumentException('Article non trouvé');
        }

        $articleDetail = $this->articleDetailFactory->create(
            $article,
            (float) $data['prix'],
            $data['stock'] ?? 0,
            $data['couleur'] ?? null,
            $data['taille'] ?? null,
            $data['sexe'] ?? null,
            $data['format'] ?? null,
            $data['formeGalenique'] ?? null,
            isset($data['prixBarre']) ? (float) $data['prixBarre'] : null,
            isset($data['tva']) ? (float) $data['tva'] : null,
            $data['codeBarre'] ?? null
        );

        $this->articleDetailRepository->save($articleDetail);

        // 🔥 Gestion des images si fournies
        if (!empty($data['images']) && is_array($data['images'])) {
            $this->syncImages($articleDetail, $data['images']);
        }

        return $articleDetail;
    }


    public function updateArticleDetail(ArticleDetail $articleDetail, array $data): ArticleDetail
    {
        if (isset($data['prix'])) {
            $articleDetail->setPrix((float) $data['prix']);
        }

        if (array_key_exists('stock', $data)) {
            $articleDetail->setStock((int) $data['stock']);
        }

        if (array_key_exists('couleur', $data)) {
            $articleDetail->setCouleur($data['couleur'] !== '' ? $data['couleur'] : null);
        }

        if (array_key_exists('taille', $data)) {
            $articleDetail->setTaille($data['taille'] !== '' ? $data['taille'] : null);
        }

        if (array_key_exists('sexe', $data)) {
            $articleDetail->setSexe($data['sexe'] !== '' ? $data['sexe'] : null);
        }

        if (array_key_exists('format', $data)) {
            $articleDetail->setFormat($data['format'] !== '' ? $data['format'] : null);
        }

        if (array_key_exists('formeGalenique', $data)) {
            $articleDetail->setFormeGalenique($data['formeGalenique'] !== '' ? $data['formeGalenique'] : null);
        }

        if (array_key_exists('prixBarre', $data)) {
            $articleDetail->setPrixBarre($data['prixBarre'] !== '' ? (float) $data['prixBarre'] : null);
        }

        if (array_key_exists('tva', $data)) {
            $articleDetail->setTva($data['tva'] !== '' ? (float) $data['tva'] : null);
        }

        if (array_key_exists('codeBarre', $data)) {
            $articleDetail->setCodeBarre($data['codeBarre'] !== '' ? $data['codeBarre'] : null);
        }

        $this->articleDetailRepository->save($articleDetail);

        // 🔥 Si images présentes dans la requête → on remplace tout
        if (array_key_exists('images', $data) && is_array($data['images'])) {
            $this->syncImages($articleDetail, $data['images']);
        }

        return $articleDetail;
    }


    public function deleteArticleDetail(ArticleDetail $articleDetail): void
    {
        $this->articleDetailRepository->remove($articleDetail);
    }

    public function formatArticleDetail(ArticleDetail $detail): array
    {
        return [
            'id' => $detail->getId(),
            'article_id' => $detail->getArticle()->getId(),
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
            'images' => $detail->getImages(),
            'article' => [
                'id' => $detail->getArticle()->getId(),
                'nom' => $detail->getArticle()->getNom(),
                'ugs' => $detail->getArticle()->getUgs(),
                'datePeremption' => $detail->getArticle()->getDatePeremption() ? $detail->getArticle()->getDatePeremption()->format('Y-m-d') : null,
                'estEmballageDefectueux' => $detail->getArticle()->isEstEmballageDefectueux(),
                'estPublie' => $detail->getArticle()->isEstPublie(),
                'description' => $detail->getArticle()->getDescription(),
                'getSousCategorie' => $detail->getArticle()->getSousCategorie() ? [
                    'id' => $detail->getArticle()->getSousCategorie()->getId(),
                    'nom' => $detail->getArticle()->getSousCategorie()->getNom(),
                    'categorie_id' => $detail->getArticle()->getSousCategorie()->getCategorie() ? $detail->getArticle()->getSousCategorie()->getCategorie()->getId() : null,
                    'categorie_nom' => $detail->getArticle()->getSousCategorie()->getCategorie() ? $detail->getArticle()->getSousCategorie()->getCategorie()->getNom() : null,
                    'description' => $detail->getArticle()->getSousCategorie()->getDescription(),
                    'image' => $detail->getArticle()->getSousCategorie()->getImage(),
                    'categorie' => $detail->getArticle()->getSousCategorie()->getCategorie() ? [
                        'id' => $detail->getArticle()->getSousCategorie()->getCategorie()->getId(),
                        'nom' => $detail->getArticle()->getSousCategorie()->getCategorie()->getNom(),
                        'description' => $detail->getArticle()->getSousCategorie()->getCategorie()->getDescription(),
                        'image' => $detail->getArticle()->getSousCategorie()->getCategorie()->getImage(),
                        'sous_categories' => null, // Pour éviter la récursion infinie
                    ] : null,

                ] : null,
                'marque' => $detail->getArticle()->getMarque() ? [
                    'id' => $detail->getArticle()->getMarque()->getId(),
                    'nom' => $detail->getArticle()->getMarque()->getNom(),
                    'description' => $detail->getArticle()->getMarque()->getDescription(),
                    'image' => $detail->getArticle()->getMarque()->getLogo(),

                ] : null,
                'image' => $detail->getArticle()->getImagePrincipale(),
                'createdAt' => $detail->getArticle()->getCreatedAt()->format('Y-m-d H:i:s'),
                'updatedAt' => $detail->getArticle()->getUpdatedAt()->format('Y-m-d H:i:s'),
            ]
        ];
    }

   public function uploadDetailImage(UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename     = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
        $extension        = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $newFilename      = $safeFilename . '_' . uniqid() . '.' . $extension;

        $uploadDir = $this->projectDir . '/public/uploads'; // tu peux mettre un sous-dossier "details"
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file->move($uploadDir, $newFilename);

        // ⚠️ il manquait un / ici
        return  $newFilename;
    }

    private function syncImages(ArticleDetail $detail, array $imagesData): void
    {
        // 1. Supprimer les anciennes images
        foreach ($detail->getImages() as $oldImage) {
            /** @var ArticleImage $oldImage */
            $this->articleImageRepository->remove($oldImage);
        }
        $detail->getImages()->clear();

        // 2. Créer les nouvelles images
        foreach ($imagesData as $imgData) {
            if (empty($imgData['url'])) {
                continue; // ignore si pas d'URL
            }

            $position = isset($imgData['position']) ? (int) $imgData['position'] : null;

            $image = $this->articleImageFactory->create(
                $detail,
                $imgData['url'],
                $position
            );

            $this->articleImageRepository->save($image);

            /** @var ArticleImage $image */
            $detail->getImages()->add($image);
        }
    }
}
