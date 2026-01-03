<?php

namespace App\Factory;

use App\Entity\Category;

class CategoryFactory
{
    public function create(
        string $nom,
        ?string $description = null,
        ?string $image = null
    ): Category {
        $category = new Category();
        $category->setNom($nom);
        $category->setDescription($description);
        $category->setImage($image);

        return $category;
    }

    public function createFromArray(array $data): Category
    {
        return $this->create(
            $data['nom'] ?? '',
            $data['description'] ?? null,
            $data['image'] ?? null
        );
    }
}
