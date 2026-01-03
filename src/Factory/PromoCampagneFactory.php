<?php

namespace App\Factory;

use App\Entity\PromoCampagne;

class PromoCampagneFactory
{
    public function createFromArray(array $data): PromoCampagne
    {
        $promo = new PromoCampagne();

        $promo->setType($data['type'] ?? 'article_detail');
        $promo->setTitre($data['titre'] ?? 'Promotion sans titre');
        $promo->setDescription($data['description'] ?? null);
        $promo->setActif($data['actif'] ?? false);

        $promo->setDebutAt(new \DateTimeImmutable($data['debutAt'] ?? 'now'));
        $promo->setFinAt(new \DateTimeImmutable($data['finAt'] ?? '+7 days'));

        if (!empty($data['heureDebut'])) {
            $promo->setHeureDebut(\DateTime::createFromFormat('H:i', $data['heureDebut']));
        }

        if (!empty($data['heureFin'])) {
            $promo->setHeureFin(\DateTime::createFromFormat('H:i', $data['heureFin']));
        }

        return $promo;
    }
}
