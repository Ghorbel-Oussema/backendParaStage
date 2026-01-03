<?php
namespace App\Facade;

use App\Entity\Order;
use App\Entity\Paiement;
use App\Repository\OrderRepository;
use App\Repository\PaiementRepository;

class PaiementFacade
{
    public function __construct(
        private PaiementRepository $repo,
        private OrderRepository $orderRepo,
    ) {}

    public function createPaiement(int $orderId, array $data): Paiement
    {
        $order = $this->orderRepo->find($orderId);
        if (!$order) {
            throw new \Exception("Commande introuvable");
        }

        $p = new Paiement();
        $p->setCommande($order);
        $p->setMethode($data['methode'] ?? 'carte');
        $p->setMontant($data['montant'] ?? $order->getMontantFinal());
        $p->setDevise($data['devise'] ?? 'TND');
        $p->setStatut('en_attente');

        $this->repo->save($p);
        return $p;
    }

    public function createPaiementEnAttenteStripe(Order $order, float $amount, string $stripePaymentId): Paiement
    {
        $p = new Paiement();
        $p->setCommande($order);
        $p->setMethode('carte');
        $p->setMontant((string)$amount);
        $p->setDevise('EUR');
        $p->setStatut('en_attente');
        $p->setReferenceTransaction($stripePaymentId);

        $this->repo->save($p);
        return $p;
    }

    public function getPaiementById(int $id): ?Paiement
    {
        return $this->repo->find($id);
    }

    public function updateStatus(Paiement $paiement, string $statut): Paiement
    {
        $paiement->setStatut($statut);
        $paiement->setUpdatedAt(new \DateTimeImmutable());
        $this->repo->save($paiement);
        return $paiement;
    }

    public function marquerCommandePayeeDepuisStripe(int $orderId, string $stripePaymentId, float $amount): void
    {
        $order = $this->orderRepo->find($orderId);
        if (!$order) {
            return;
        }

        $paiement = new Paiement();
        $paiement->setCommande($order);
        $paiement->setMethode('carte');
        $paiement->setMontant((string) $amount);
        $paiement->setDevise('EUR');
        $paiement->marquerCommeValide();
        $paiement->setReferenceTransaction($stripePaymentId);

        $this->repo->save($paiement);

        $order->setStatut('payee');
        $this->orderRepo->save($order);
    }
}
