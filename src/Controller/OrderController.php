<?php

namespace App\Controller;

use App\Facade\OrderFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/orders')]
class OrderController extends AbstractController
{
    public function __construct(private OrderFacade $orderFacade) {}

    /**
     * Créer une commande avec items
     */
    #[Route('', name: 'order_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        try {
            if (empty($data['personneId'])) {
                throw new \InvalidArgumentException('personneId est requis');
            }

            $order = $this->orderFacade->createOrder((int)$data['personneId'], $data);
            $formatted = $this->orderFacade->formatOrder($order);

            return $this->json([
                'success' => true,
                'data' => $formatted,
                'message' => 'Commande créée avec succès',
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Erreur lors de la création de la commande',
            ], 500);
        }
    }

    /**
     * Get all orders + items
     */
    #[Route('', name: 'order_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $orders = $this->orderFacade->getAllOrders();

        return $this->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Get orders by user (personne)
     */
    #[Route('/user/{personneId}', name: 'order_by_user', methods: ['GET'])]
    public function byUser(int $personneId): JsonResponse
    {
        $orders = $this->orderFacade->getOrdersByPersonne($personneId);

        return $this->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Get one order by id
     */
    #[Route('/{id}', name: 'order_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $order = $this->orderFacade->getOrderById($id);

        if (!$order) {
            return $this->json([
                'success' => false,
                'error' => 'Commande non trouvée',
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => $this->orderFacade->formatOrder($order),
        ]);
    }

    /**
     * Delete order by id
     */
    #[Route('/{id}', name: 'order_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $order = $this->orderFacade->getOrderById($id);

        if (!$order) {
            return $this->json([
                'success' => false,
                'error' => 'Commande non trouvée',
            ], 404);
        }

        $this->orderFacade->deleteOrder($order);

        return $this->json([
            'success' => true,
            'message' => 'Commande supprimée avec succès',
        ]);
    }
    #[Route('/{id}/status', name: 'order_update_status', methods: ['PATCH'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true) ?? [];

        if (empty($payload['statut'])) {
            return $this->json([
                'success' => false,
                'error'   => 'Champ "statut" requis',
            ], 400);
        }
        $order = $this->orderFacade->getOrderById($id);
        if (!$order) {
            return $this->json([
                'success' => false,
                'error'   => 'Commande non trouvée',
            ], 404);
        }

        try {
            $this->orderFacade->updateStatus($order, $payload['statut']);

            return $this->json([
                'success' => true,
                'message' => 'Statut mis à jour',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 400);
        }
    }
}
