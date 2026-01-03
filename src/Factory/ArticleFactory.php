<?php

namespace App\Factory;

use App\Entity\Article;
use App\Entity\SousCategorie;
use App\Entity\Marque;

class ArticleFactory
{
    public function create(
        string $nom,
        string $ugs,
        SousCategorie $sousCategorie,
        Marque $marque,
        ?string $description = null,
        ?string $imagePrincipale = null,
        bool $estPublie = true,
        ?\DateTimeInterface $datePeremption = null,
        bool $estEmballageDefectueux = false
    ): Article {
        $article = new Article();
        $article->setNom($nom);
        $article->setUgs($ugs);
        $article->setSousCategorie($sousCategorie);
        $article->setMarque($marque);
        $article->setDescription($description);
        $article->setImagePrincipale($imagePrincipale);
        $article->setEstPublie($estPublie);
        $article->setDatePeremption($datePeremption);
        $article->setEstEmballageDefectueux($estEmballageDefectueux);

        return $article;
    }

    public function createFromArray(array $data, SousCategorie $sousCategorie, Marque $marque): Article
    {
        return $this->create(
            $data['nom'] ?? '',
            $data['ugs'] ?? '',
            $sousCategorie,
            $marque,
            $data['description'] ?? null,
            $data['imagePrincipale'] ?? null,
            $data['estPublie'] ?? true,
            isset($data['datePeremption']) ? new \DateTime($data['datePeremption']) : null,
            $data['estEmballageDefectueux'] ?? false
        );
    }
}