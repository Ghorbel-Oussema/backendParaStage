<?php

namespace App\Security;

use App\Repository\PersonneRepository;
use App\Service\JwtService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class JwtAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private JwtService $jwtService,
        private PersonneRepository $personneRepository
    ) {}

    public function supports(Request $request): ?bool
    {
        $auth = $request->headers->get('Authorization');

        return $auth && str_starts_with($auth, 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $authHeader = $request->headers->get('Authorization', '');
        $token = substr($authHeader, 7); // après "Bearer "

        if (!$token) {
            throw new CustomUserMessageAuthenticationException('Token manquant');
        }

        $payload = $this->jwtService->decodeToken($token);
        if (!$payload) {
            throw new CustomUserMessageAuthenticationException('Token invalide ou expiré');
        }

        $userId = $payload['sub'] ?? null;
        if (!$userId) {
            throw new CustomUserMessageAuthenticationException('Token invalide (sub manquant)');
        }

        // On charge l'utilisateur depuis la BDD
        return new SelfValidatingPassport(
            new UserBadge((string) $userId, function (string $id) {
                $user = $this->personneRepository->find($id);
                if (!$user) {
                    throw new CustomUserMessageAuthenticationException('Utilisateur non trouvé');
                }
                return $user;
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?JsonResponse
    {
        // On laisse la requête continuer jusqu'au controller
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?JsonResponse
    {
        return new JsonResponse([
            'error'   => 'Authentification JWT échouée',
            'message' => $exception->getMessage(),
        ], 401);
    }
}
