<?php

namespace App\Service;

use App\Entity\Personne;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    private string $secret;
    private string $algo;

    public function __construct(string $jwtSecret = null, string $algo = 'HS256')
    {
        // utiliser la variable d'environnement JWT_SECRET si non passé
        $this->secret = $jwtSecret ?? $_ENV['JWT_SECRET'] ?? 'CHANGE_ME';
        $this->algo = $algo;
    }

    /**
     * Génère un JWT pour l'accès (1h)
     */
    public function generateAccessToken(Personne $user): string
    {
        $payload = [
            'sub' => $user->getId(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'iat' => time(),
            'exp' => time() + 3600, // 1h
        ];

        return JWT::encode($payload, $this->secret, $this->algo);
    }

    /**
     * Génère un refresh token (7 jours)
     */
    public function generateRefreshToken(Personne $user): string
    {
        $payload = [
            'sub' => $user->getId(),
            'iat' => time(),
            'exp' => time() + 604800, // 7 jours
        ];

        return JWT::encode($payload, $this->secret, $this->algo);
    }

    /**
     * Décoder un token JWT et renvoyer le payload
     * @return array|null
     */
    public function decodeToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algo));
            return (array) $decoded;
        } catch (\Exception $e) {
            return null; // token invalide ou expiré
        }
    }

    /**
     * Vérifie si le token est valide et non expiré
     */
    public function isTokenValid(string $token): bool
    {
        return $this->decodeToken($token) !== null;
    }
}
