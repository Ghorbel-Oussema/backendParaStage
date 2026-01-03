<?php

namespace App\Factory;

use App\Entity\PromoCampagne;
use App\Entity\PromoCampagneArticleDetail;
use App\Entity\ArticleDetail;

class PromoCampagneArticleDetailFactory
{
    public function create(
        PromoCampagne $promo,
        ArticleDetail $detail,
        ?string $remisePercent = null,
        ?string $prixPromo = null,
        ?int $stockAlloue = null
    ): PromoCampagneArticleDetail {
        $pad = new PromoCampagneArticleDetail();
        $pad->setPromoCampagne($promo);
        $pad->setArticleDetail($detail);
        $pad->setRemisePercent($remisePercent);
        $pad->setPrixPromo($prixPromo);
        $pad->setStockAlloue($stockAlloue);

        return $pad;
    }
}
