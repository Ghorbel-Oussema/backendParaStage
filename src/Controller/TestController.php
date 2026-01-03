<?php

namespace App\Controller;

use App\Entity\Personne;
use App\Repository\PersonneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/api/test')]
class TestController extends AbstractController
{
    #[Route('', name: 'test_index', methods: ['GET'])]
    public function index(PersonneRepository $repo): JsonResponse
    {
        $start = microtime(true);

        $personnes = $repo->findAll();

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'data' => $personnes
        ], 200, [], ['groups' => 'personne:read']);
    }

    #[Route('/{id}', name: 'test_show', methods: ['GET'])]
    public function show(Personne $personne): JsonResponse
    {
        return $this->json($personne, 200, [], ['groups' => 'personne:read']);
    }

    #[Route('', name: 'test_store', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $start = microtime(true);

        $data = json_decode($request->getContent(), true);
        $personne = new Personne();
        $personne->setFirstname($data['firstname'] ?? '');
        $personne->setName($data['name'] ?? '');
        $personne->setAge($data['age'] ?? 0);
        $personne->setPhone($data['phone'] ?? 0);

        $em->persist($personne);
        $em->flush();

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'data' => $personne
        ], 201, [], ['groups' => 'personne:read']);
    }

    #[Route('/{id}', name: 'test_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Personne $personne, EntityManagerInterface $em): JsonResponse
    {
        $start = microtime(true);

        $data = json_decode($request->getContent(), true);
        $personne->setFirstname($data['firstname'] ?? $personne->getFirstname());
        $personne->setName($data['name'] ?? $personne->getName());
        $personne->setAge($data['age'] ?? $personne->getAge());
        $personne->setPhone($data['phone'] ?? $personne->getPhone());

        $em->flush();

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'data' => $personne
        ], 200, [], ['groups' => 'personne:read']);
    }

    #[Route('/{id}', name: 'test_delete', methods: ['DELETE'])]
    public function delete(Personne $personne, EntityManagerInterface $em): JsonResponse
    {
        $start = microtime(true);

        $em->remove($personne);
        $em->flush();

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'message' => 'Personne supprimée'
        ]);
    }
}
