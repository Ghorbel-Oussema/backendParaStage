<?php

namespace App\Controller;

use App\Entity\Personne;
use App\Repository\PersonneRepository;
use App\Service\RedisService;
use App\Service\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[Route('/api/personnes')]
class PersonneController extends AbstractController
{
    private const CACHE_KEY = 'personnes_all';

    #[Route('', name: 'personne_index', methods: ['GET'])]
    public function index(PersonneRepository $repo, RedisService $redis): JsonResponse
    {
        $start = microtime(true);

        $personnes = $redis->get(self::CACHE_KEY);
        $source = 'cache';

        if (!$personnes) {
            $personnesEntities = $repo->findAll();
            $personnes = array_map(fn($p) => [
                'id' => $p->getId(),
                'firstname' => $p->getFirstname(),
                'name' => $p->getName(),
                'age' => $p->getAge(),
                'phone' => $p->getPhone(),
                'email' => $p->getEmail(),
                'roles' => $p->getRoles(),
            ], $personnesEntities);

            $redis->set(self::CACHE_KEY, $personnes, 3600);
            $source = 'database';
        }

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => $source,
            'data' => $personnes
        ]);
    }
    #[Route('/me', name: 'personne_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        /** @var Personne|null $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Utilisateur non authentifié'], 401);
        }

        return $this->json([
            'id' => $user->getId(),
            'firstname' => $user->getFirstname(),
            'name' => $user->getName(),
            'age' => $user->getAge(),
            'phone' => $user->getPhone(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'profileImage' => $user->getProfileImage(),
        ], 200, [], ['groups' => 'personne:read']);
    }

    #[Route('/{id}', name: 'personne_show', methods: ['GET'])]
    public function show(int $id, PersonneRepository $repo): JsonResponse
    {
        $personne = $repo->find($id);

        if (!$personne) {
            return $this->json(['error' => 'Personne non trouvée'], 404);
        }

        return $this->json($personne, 200, [], ['groups' => 'personne:read']);
    }


    #[Route('', name: 'personne_store', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $em, RedisService $redis, UserPasswordHasherInterface $hasher): JsonResponse
    {
        $personne = new Personne();

        // Récupération des champs depuis JSON ou form-data
        $data = json_decode($request->getContent(), true) ?? [];

        $personne->setFirstname($data['firstname'] ?? $request->request->get('firstname', ''));
        $personne->setName($data['name'] ?? $request->request->get('name', ''));
        $personne->setAge((int)($data['age'] ?? $request->request->get('age', 0)));
        $personne->setPhone((int)($data['phone'] ?? $request->request->get('phone', 0)));
        $personne->setEmail($data['email'] ?? $request->request->get('email', ''));
        $personne->setRoles($data['roles'] ?? ['ROLE_USER']);

        $plainPassword = $data['password'] ?? $request->request->get('password', '123456');
        $personne->setPassword($hasher->hashPassword($personne, $plainPassword));

        // profileImage = null par défaut
        $personne->setProfileImage(null);

        // Gestion de l'upload si fichier envoyé (optionnel)
        $uploadedFile = $request->files->get('profileImage');
        if ($uploadedFile) {
            $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
            $newFilename = $safeFilename . '_' . uniqid() . '.' . $uploadedFile->guessExtension();

            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);

            $uploadedFile->move($uploadDir, $newFilename);

            $personne->setProfileImage('/uploads/' . $newFilename);
        }

        $em->persist($personne);
        $em->flush();
        $redis->delete(PersonneController::CACHE_KEY);

        return $this->json($personne, 201, [], ['groups' => 'personne:read']);
    }






    #[Route('/{id}', name: 'personne_delete', methods: ['DELETE'])]
    public function delete(Personne $personne, EntityManagerInterface $em, RedisService $redis): JsonResponse
    {
        $start = microtime(true);

        $em->remove($personne);
        $em->flush();
        $redis->delete(self::CACHE_KEY);

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'message' => 'Personne supprimée'
        ]);
    }







    #[Route('/{id}/update', name: 'personne_update', methods: ['POST', 'PUT', 'PATCH'])]
    public function test(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        PersonneRepository $repo,
        RedisService $redis,
        UserPasswordHasherInterface $hasher
    ): JsonResponse {
        $start = microtime(true);

        $personne = $repo->find($id);
        if (!$personne) {
            return $this->json(['error' => 'Personne non trouvée'], 404);
        }

        // 🔹 1. Fusion JSON + form-data
        $data = [];
        $contentType = $request->headers->get('Content-Type') ?? '';
        if (str_contains($contentType, 'application/json')) {
            $data = json_decode($request->getContent(), true) ?? [];
        }
        // Ajouter les champs form-data si présents
        $data = array_merge($data, $request->request->all());

        // 🔹 2. Mise à jour dynamique des champs
        foreach (['firstname', 'name', 'age', 'phone', 'email'] as $field) {
            if (isset($data[$field])) {
                $setter = 'set' . ucfirst($field);
                $value = in_array($field, ['age', 'phone']) ? (int)$data[$field] : $data[$field];
                $personne->$setter($value);
            }
        }

        // 🔹 3. Rôles
        if (isset($data['roles'])) {
            $roles = is_array($data['roles']) ? $data['roles'] : [$data['roles']];
            $personne->setRoles($roles);
        }

        // 🔹 4. Mot de passe
        if (!empty($data['password'])) {
            $personne->setPassword($hasher->hashPassword($personne, $data['password']));
        }

        // 🔹 5. Upload fichier
        $uploadedFile = $request->files->get('profileImage');
        if ($uploadedFile) {
            $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalFilename);
            $newFilename = $safeFilename . '_' . uniqid() . '.' . $uploadedFile->guessExtension();

            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);

            // Supprimer l'ancienne image si elle existe
            if ($personne->getProfileImage()) {
                $oldPath = $this->getParameter('kernel.project_dir') . '/public' . $personne->getProfileImage();
                if (file_exists($oldPath)) unlink($oldPath);
            }

            $uploadedFile->move($uploadDir, $newFilename);
            $personne->setProfileImage('/uploads/' . $newFilename);
        }

        // 🔹 6. Sauvegarde et suppression cache
        $em->flush();
        $redis->delete(self::CACHE_KEY);

        $duration = round((microtime(true) - $start) * 1000, 2);

        return $this->json([
            'duration_ms' => $duration,
            'source' => 'database',
            'data' => $personne
        ], 200, [], ['groups' => 'personne:read']);
    }







    // ---------- Auth routes ----------

    #[Route('/login', name: 'personne_login', methods: ['POST'])]
    public function login(Request $request, PersonneRepository $repo, UserPasswordHasherInterface $hasher, JwtService $jwtService): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        $user = $repo->findOneBy(['email' => $email]);
        if (!$user || !$hasher->isPasswordValid($user, $password)) {
            return $this->json(['error' => 'Identifiants invalides'], 401);
        }

        $accessToken = $jwtService->generateAccessToken($user);
        $refreshToken = $jwtService->generateRefreshToken($user);
        $user->setRefreshToken($refreshToken);
        $repo->save($user, true);

        return $this->json([
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => 3600,
            'user' => [
                'id' => $user->getId(),
                'firstname' => $user->getFirstname(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
                'profileImage' => $user->getProfileImage(),
            ]
        ]);
    }

    #[Route('/refresh', name: 'personne_refresh', methods: ['POST'])]
    public function refresh(Request $request, PersonneRepository $repo, JwtService $jwtService, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $refreshToken = $data['refresh_token'] ?? '';

        $payload = $jwtService->decodeToken($refreshToken);
        if (!$payload) return $this->json(['error' => 'Token invalide'], 401);

        $user = $repo->find($payload['sub']);
        if (!$user || $user->getRefreshToken() !== $refreshToken) {
            return $this->json(['error' => 'Token invalide'], 401);
        }

        $accessToken = $jwtService->generateAccessToken($user);
        $newRefreshToken = $jwtService->generateRefreshToken($user);
        $user->setRefreshToken($newRefreshToken);
        $repo->save($user, true); // ✅ OK

        return $this->json([
            'access_token' => $accessToken,
            'refresh_token' => $newRefreshToken,
            'expires_in' => 3600
        ]);
    }

    #[Route('/logout', name: 'personne_logout', methods: ['POST'])]
    public function logout(Request $request, PersonneRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $authHeader = $request->headers->get('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return $this->json(['error' => 'Token manquant'], 401);
        }

        $token = substr($authHeader, 7);
        $user = $repo->findOneBy(['refreshToken' => $token]);
        if ($user) {
            $user->setRefreshToken(null);
            $em->flush();
        }

        return $this->json(['message' => 'Déconnexion réussie']);
    }
    #[Route('/forget-password', name: 'personne_forget_password', methods: ['POST'])]
    public function forgetPassword(
        Request $request,
        PersonneRepository $repo,
        RedisService $redis,
        MailerInterface $mailer
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';

        $user = $repo->findOneBy(['email' => $email]);
        if (!$user) {
            return $this->json(['message' => 'Email non trouvé'], 404);
        }

        $otp = random_int(100000, 999999);
        $redis->set("reset_password:$email", $otp, 600); // TTL 10 min

        $emailMessage = (new Email())
            ->from('oussema.ghorbel.jci@gmail.com')
            ->to($email)
            ->subject('Réinitialisation du mot de passe')
            ->text("Votre code de réinitialisation est : $otp");

        $mailer->send($emailMessage);

        return $this->json(['message' => 'Code OTP envoyé par email', 'otp' => $otp]);
    }



    #[Route('/reset-password', name: 'personne_reset_password', methods: ['POST'])]
    public function resetPassword(Request $request, PersonneRepository $repo, UserPasswordHasherInterface $hasher, RedisService $redis, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';
        $otp = $data['otp'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        $savedOtp = $redis->get("reset_password:$email");
        if (!$savedOtp || $savedOtp != $otp) {
            return $this->json(['error' => 'OTP invalide ou expiré'], 401);
        }

        $user = $repo->findOneBy(['email' => $email]);
        if (!$user) return $this->json(['error' => 'Utilisateur non trouvé'], 404);

        $user->setPassword($hasher->hashPassword($user, $newPassword));
        $em->flush();

        $redis->delete("reset_password:$email");

        return $this->json(['message' => 'Mot de passe réinitialisé avec succès']);
    }


    #[Route('/change-password', name: 'personne_change_password', methods: ['POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): JsonResponse {
        /** @var \App\Entity\Personne $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->json(['error' => 'Utilisateur non authentifié'], 401);
        }

        // Fusion JSON + form-data
        $data = json_decode($request->getContent(), true) ?? [];
        $data = array_merge($data, $request->request->all());

        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        if (!$hasher->isPasswordValid($user, $currentPassword)) {
            return $this->json(['error' => 'Mot de passe actuel incorrect'], 401);
        }

        $user->setPassword($hasher->hashPassword($user, $newPassword));
        $em->flush();

        return $this->json(['message' => 'Mot de passe modifié avec succès']);
    }
}
