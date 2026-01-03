<?php

namespace App\Factory;

use App\Entity\SousCategorie;
use App\Entity\Category;

class SousCategorieFactory
{
    public function create(
        string $nom,
        Category $categorie,
        ?string $description = null,
        ?string $image = null
    ): SousCategorie {
        $sousCategorie = new SousCategorie();
        $sousCategorie->setNom($nom);
        $sousCategorie->setCategorie($categorie);
        $sousCategorie->setDescription($description);
        $sousCategorie->setImage($image);

        return $sousCategorie;
    }

    public function createFromArray(array $data, Category $categorie): SousCategorie
    {
        return $this->create(
            $data['nom'] ?? '',
            $categorie,
            $data['description'] ?? null,
            $data['image'] ?? null
        );
    }
}