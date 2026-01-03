<?php

namespace App\Factory;

use App\Entity\Order;
use App\Entity\Paiement;

class PaiementFactory
{
    /**
     * $data attendu :
     * [
     *   'methode' => 'carte' | 'paypal' | 'especes' | 'autre',
     *   'montant' => '150.000',
     *   'devise'  => 'TND',
     *   'referenceTransaction' => 'TRX-123', (optionnel)
     *   'statut'  => 'en_attente' | 'valide' | 'echoue' | 'rembourse' (optionnel)
     * ]
     */
    public function create(Order $order, array $data): Paiement
    {
        $paiement = new Paiement();

        $paiement->setCommande($order);
        $paiement->setMethode($data['methode'] ?? 'carte');
        $paiement->setMontant($data['montant'] ?? $order->getMontantFinal());
        $paiement->setDevise($data['devise'] ?? 'TND');
        $paiement->setReferenceTransaction($data['referenceTransaction'] ?? null);

        // statut initial
        if (!empty($data['statut'])) {
            $paiement->setStatut($data['statut']);
        } else {
            $paiement->setStatut('en_attente');
        }

        // datePaiement est déjà initialisée dans le constructeur de l'entity

        return $paiement;
    }
}
