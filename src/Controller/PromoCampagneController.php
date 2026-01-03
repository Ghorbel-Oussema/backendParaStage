<?php

namespace App\Controller;

use App\Facade\PromoCampagneFacade;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/promos')]
class PromoCampagneController extends AbstractController
{
    public function __construct(private PromoCampagneFacade $facade) {}

    #[Route('/create', name: 'promo_create', methods: ['POST'])]
    public function create(Request $req): JsonResponse
    {
        $data = json_decode($req->getContent(), true) ?? [];

        try {
            $promo = $this->facade->createPromo($data);

            return $this->json([
                'success' => true,
                'id'      => $promo->getId(),
            ], 201);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 400);
        }
    }

    #[Route('/active', name: 'promo_active', methods: ['GET'])]
    public function active(): JsonResponse
    {
        $promos = $this->facade->getActivePromos();

        return $this->json([
            'success' => true,
            'data'    => $promos,
        ]);
    }
}
