<?php

namespace App\Facade;

use App\Entity\PromoCampagne;
use App\Factory\PromoCampagneFactory;
use App\Factory\PromoCampagneArticleDetailFactory;
use App\Repository\PromoCampagneRepository;
use App\Repository\PromoCampagneArticleDetailRepository;
use App\Repository\ArticleDetailRepository;

class PromoCampagneFacade
{
    public function __construct(
        private PromoCampagneRepository $promoRepo,
        private PromoCampagneFactory $promoFactory,
        private PromoCampagneArticleDetailRepository $promoDetailRepo,
        private ArticleDetailRepository $articleDetailRepo,
        private PromoCampagneArticleDetailFactory $promoDetailFactory,
    ) {}

    public function createPromo(array $data): PromoCampagne
    {
        // 1) Créer la campagne principale
        $promo = $this->promoFactory->createFromArray($data);
        $this->promoRepo->save($promo);

        // 2) Lier des ArticleDetail si "articles" est fourni
        if (!empty($data['articles']) && is_array($data['articles'])) {
            foreach ($data['articles'] as $line) {

                if (empty($line['articleDetailId'])) {
                    // on peut soit ignorer, soit throw
                    throw new \InvalidArgumentException('articleDetailId manquant dans un élément "articles"');
                }

                $detail = $this->articleDetailRepo->find($line['articleDetailId']);
                if (!$detail) {
                    throw new \InvalidArgumentException('ArticleDetail introuvable: ' . $line['articleDetailId']);
                }

                $promoDetail = $this->promoDetailFactory->create(
                    $promo,
                    $detail,
                    $line['remisePercent'] ?? null,
                    $line['prixPromo'] ?? null,
                    $line['stockAlloue'] ?? null,
                );

                $this->promoDetailRepo->save($promoDetail);
            }
        }

        return $promo;
    }

    public function getActivePromos(): array
    {
        return $this->promoRepo->findCampagnesActives();
    }
}
