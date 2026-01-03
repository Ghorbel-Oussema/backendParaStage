<?php

// src/Facade/OrderFacade.php

namespace App\Facade;

use App\Entity\Order;
use App\Entity\OrderItems;
use App\Entity\Coupon;
use App\Repository\PersonneRepository;
use App\Repository\ArticleDetailRepository;
use App\Repository\OrderRepository;
use App\Repository\CouponRepository;
use App\Repository\PromoCampagneArticleDetailRepository;

class OrderFacade
{
    public function __construct(
        private PersonneRepository $personneRepo,
        private ArticleDetailRepository $detailRepo,
        private OrderRepository $orderRepo,
        private CouponRepository $couponRepo,
        private PromoCampagneArticleDetailRepository $promoDetailRepo,
    ) {}

    public function createOrder(int $personneId, array $data): Order
    {
        $personne = $this->personneRepo->find($personneId);
        if (!$personne) {
            throw new \InvalidArgumentException('Personne introuvable');
        }

        if (empty($data['items']) || !is_array($data['items'])) {
            throw new \InvalidArgumentException('Items obligatoire');
        }

        $order = new Order();
        $order->setPersonne($personne);
        $order->setStatut('en_attente');
        $order->setMethodePaiement($data['methodePaiement'] ?? 'cash_on_delivery');
        $order->setAdresseLivraison($data['adresseLivraison'] ?? '');
        $order->setFraisLivraison($data['fraisLivraison'] ?? null);
        $order->setCreditUtilise($data['creditUtilise'] ?? '0');
        $order->setPointsGagnes($data['pointsGagnes'] ?? 0);
        $order->setPointsUtilises($data['pointsUtilises'] ?? 0);

        $montantTotal = 0.0;

        // 1) Préparer les promos par articleDetail
        $promoByDetailId = [];
        foreach ($this->promoDetailRepo->findAll() as $pdetail) {
            $promo = $pdetail->getPromoCampagne();
            if ($promo && $promo->estEnCours()) {
                $promoByDetailId[$pdetail->getArticleDetail()->getId()] = $pdetail;
            }
        }

        // 2) Construire les items
        foreach ($data['items'] as $itemData) {
            $detailId = $itemData['articleDetailId'] ?? null;
            $qte      = (int)($itemData['quantite'] ?? 1);

            if (!$detailId) {
                throw new \InvalidArgumentException('articleDetailId manquant pour un item');
            }

            $detail = $this->detailRepo->find($detailId);
            if (!$detail) {
                throw new \InvalidArgumentException('ArticleDetail introuvable: ' . $detailId);
            }

            $prixBase = (float) $detail->getPrix();
            $prixApplique = $prixBase;
            $remiseUnit   = null;

            if (isset($promoByDetailId[$detailId])) {
                $promoDetail = $promoByDetailId[$detailId];
                $prixPromo = (float) $promoDetail->getPrixFinal();
                if ($prixPromo < $prixBase) {
                    $remiseUnit   = (string)($prixBase - $prixPromo);
                    $prixApplique = $prixPromo;
                }
            }

            $item = new OrderItems();
            $item->setCommande($order);
            $item->setArticleDetail($detail);
            $item->setQuantite($qte);
            $item->setPrixUnitaire((string)$prixApplique);
            $item->setRemiseUnit($remiseUnit);

            $order->addItem($item);

            $montantTotal += $prixApplique * $qte;
        }

        // 3) Application éventuelle d'un coupon
        if (!empty($data['couponCode'])) {
            $coupon = $this->couponRepo->findOneBy(['code' => $data['couponCode']]);
            if ($coupon && $coupon->isValide()) {
                $donneesCommande = [
                    'montant_total'     => $montantTotal,
                    'categories'        => [],      // à remplir si tu veux gérer par catégorie
                    'premiere_commande' => false,   // à adapter
                ];

                if ($coupon->verifierConditions($donneesCommande)) {
                    $remise = $coupon->calculerRemise($montantTotal);
                    $montantTotal -= $remise;

                    if (method_exists($order, 'setCoupon')) {
                        $order->setCoupon($coupon);
                        $order->setRemiseCoupon((string) $remise);
                    }
                }
            }
        }

        // 4) Frais de livraison + crédit
        if ($order->getFraisLivraison() !== null) {
            $montantTotal += (float) $order->getFraisLivraison();
        }
        $montantTotal -= (float) $order->getCreditUtilise();
        $montantTotal = max(0, $montantTotal);

        $order->setMontantTotal((string) $montantTotal);

        $this->orderRepo->save($order);

        return $order;
    }

    public function getOrderById(int $id): ?Order
    {
        return $this->orderRepo->find($id);
    }

    public function deleteOrder(Order $order): void
    {
        $this->orderRepo->remove($order);
    }

    // Formatage pour l'API
    public function formatOrder(Order $order): array
    {
        $items = [];
        /** @var OrderItems $item */
        foreach ($order->getItems() as $item) {
            $items[] = [
                'id'              => $item->getId(),
                'articleDetailId' => $item->getArticleDetail()?->getId(),
                'nomArticle'      => $item->getNomArticle(),
                'quantite'        => $item->getQuantite(),
                'prixUnitaire'    => $item->getPrixUnitaire(),
                'remiseUnit'      => $item->getRemiseUnit(),
                'sousTotal'       => $item->getSousTotal(),
            ];
        }

        return [
            'id'              => $order->getId(),
            'personneId'      => $order->getPersonne()?->getId(),
            'statut'          => $order->getStatut(),
            'statutLibelle'   => $order->getStatutLibelle(),
            'montantTotal'    => $order->getMontantTotal(),
            'montantFinal'    => $order->getMontantFinal(),
            'methodePaiement' => $order->getMethodePaiement(),
            'adresseLivraison'=> $order->getAdresseLivraison(),
            'fraisLivraison'  => $order->getFraisLivraison(),
            'items'           => $items,
        ];
    }

    public function getAllOrders(): array
    {
        return array_map(
            fn (Order $o) => $this->formatOrder($o),
            $this->orderRepo->findAll()
        );
    }

    public function getOrdersByPersonne(int $personneId): array
    {
        return array_map(
            fn (Order $o) => $this->formatOrder($o),
            $this->orderRepo->findBy(['personne' => $personneId])
        );
    }

    public function updateStatus(Order $order, string $statut): Order
    {
        $valid = ['en_attente','payee','expediee','livree','annulee'];
        if (!in_array($statut, $valid, true)) {
            throw new \InvalidArgumentException('Statut invalide');
        }

        if ($order->estAnnulee()) {
            throw new \InvalidArgumentException('Commande déjà annulée');
        }

        // business rule exemple: on ne peut pas revenir de livrée à payee
        if ($order->estLivree() && $statut !== 'livree') {
            throw new \InvalidArgumentException('Commande déjà livrée');
        }

        $order->setStatut($statut);
        $order->setUpdatedAt(new \DateTimeImmutable());

        $this->orderRepo->save($order);

        return $order;
    }
}
