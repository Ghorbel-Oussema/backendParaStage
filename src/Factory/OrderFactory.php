<?php

namespace App\Factory;

use App\Entity\Order;
use App\Entity\OrderItems;
use App\Entity\Personne;
use App\Entity\ArticleDetail;
use Doctrine\ORM\EntityManagerInterface;

class OrderFactory
{
    public function __construct(private EntityManagerInterface $em) {}

    public function create(
        Personne $personne,
        array $data
    ): Order {
        $order = new Order();
        $order->setPersonne($personne);
        $order->setStatut($data['statut'] ?? 'en_attente');
        $order->setMontantTotal($data['montantTotal']);
        $order->setMethodePaiement($data['methodePaiement']);
        $order->setAdresseLivraison($data['adresseLivraison']);
        $order->setFraisLivraison($data['fraisLivraison'] ?? null);
        $order->setCreditUtilise($data['creditUtilise'] ?? '0');
        $order->setPointsGagnes($data['pointsGagnes'] ?? 0);
        $order->setPointsUtilises($data['pointsUtilises'] ?? 0);

        // Ajouter les items
        foreach ($data['items'] as $itemData) {
            $articleDetail = $this->em->getRepository(ArticleDetail::class)->find($itemData['articleDetailId']);
            if (!$articleDetail) {
                throw new \InvalidArgumentException("ArticleDetail introuvable: " . $itemData['articleDetailId']);
            }

            $item = new OrderItems();
            $item->setCommande($order);
            $item->setArticleDetail($articleDetail);
            $item->setQuantite($itemData['quantite']);
            $item->setPrixUnitaire($itemData['prixUnitaire']);
            $item->setRemiseUnit($itemData['remiseUnit'] ?? null);

            $order->addItem($item); // ⚠️ à ajouter dans l’entité Order
        }

        return $order;
    }
}
