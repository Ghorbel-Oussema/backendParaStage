<?php

namespace App\Controller;

use App\Facade\PaiementFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/paiements')]
class PaiementController extends AbstractController
{
    public function __construct(private PaiementFacade $facade) {}

    #[Route('/create/{orderId}', name: 'paiement_create', methods: ['POST'])]
    public function create(int $orderId, Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        try {
            $p = $this->facade->createPaiement($orderId, $data);

            return $this->json([
                'success' => true,
                'data' => [
                    'id'      => $p->getId(),
                    'statut'  => $p->getStatut(),
                    'montant' => $p->getMontant(),
                ]
            ], 201);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 400);
        }
    }

    #[Route('/{id}/status', name: 'paiement_update_status', methods: ['PATCH'])]
    public function updateStatus(int $id, Request $req): JsonResponse
    {
        $payload = json_decode($req->getContent(), true) ?? [];

        if (!isset($payload['statut'])) {
            return $this->json(['error' => 'Champ "statut" manquant'], 400);
        }

        $paiement = $this->facade->getPaiementById($id);
        if (!$paiement) {
            return $this->json(['error' => 'Paiement non trouvé'], 404);
        }

        $this->facade->updateStatus($paiement, $payload['statut']);

        return $this->json([
            'success' => true,
            'message' => 'Statut mis à jour avec succès',
        ]);
    }
}
