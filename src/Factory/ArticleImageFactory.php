<?php

namespace App\Factory;

use App\Entity\ArticleImage;
use App\Entity\ArticleDetail;

class ArticleImageFactory
{
    public function create(
        ArticleDetail $articleDetail,
        string $url,
        ?int $position = null
    ): ArticleImage {
        $image = new ArticleImage();
        $image->setArticleDetail($articleDetail);
        $image->setUrl($url);
        $image->setPosition($position);
        
        return $image;
    }
}