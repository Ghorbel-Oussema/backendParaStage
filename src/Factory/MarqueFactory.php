<?php

namespace App\Factory;

use App\Entity\Marque;

class MarqueFactory
{
    public function create(
        string $nom,
        string $slug,
        ?string $description = null,
        ?string $logo = null
    ): Marque {
        $marque = new Marque();
        $marque->setNom($nom);
        $marque->setSlug($slug);
        $marque->setDescription($description);
        $marque->setLogo($logo);

        return $marque;
    }

    public function createFromArray(array $data): Marque
    {
        return $this->create(
            $data['nom'] ?? '',
            $data['slug'] ?? $this->generateSlug($data['nom'] ?? ''),
            $data['description'] ?? null,
            $data['logo'] ?? null
        );
    }

    private function generateSlug(string $nom): string
    {
        $slug = strtolower($nom);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug . '-' . uniqid();
    }
}