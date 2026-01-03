<?php

namespace App\Factory;

use App\Entity\ArticleDetail;
use App\Entity\Article;

class ArticleDetailFactory
{
    public function create(
        Article $article,
        float $prix,
        int $stock = 0,
        ?string $couleur = null,
        ?string $taille = null,
        ?string $sexe = null,
        ?string $format = null,
        ?string $formeGalenique = null,
        ?float $prixBarre = null,
        ?float $tva = null,
        ?string $codeBarre = null
    ): ArticleDetail {
        $detail = new ArticleDetail();
        $detail->setArticle($article);
        $detail->setPrix($prix);
        $detail->setStock($stock);
        $detail->setCouleur($couleur);
        $detail->setTaille($taille);
        $detail->setSexe($sexe);
        $detail->setFormat($format);
        $detail->setFormeGalenique($formeGalenique);
        $detail->setPrixBarre($prixBarre);
        $detail->setTva($tva);
        $detail->setCodeBarre($codeBarre);
        
        return $detail;
    }
}