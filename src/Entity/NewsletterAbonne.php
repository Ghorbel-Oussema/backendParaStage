<?php

namespace App\Entity;

use App\Repository\NewsletterAbonneRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: NewsletterAbonneRepository::class)]
#[ORM\Table(name: 'newsletter_abonne')]
class NewsletterAbonne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 255, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    private string $email;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $nom = null;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $dateAbonnement;

    #[ORM\Column(type: "boolean")]
    private bool $actif = true;

    public function __construct()
    {
        $this->dateAbonnement = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): self { $this->nom = $nom; return $this; }

    public function getDateAbonnement(): \DateTimeInterface { return $this->dateAbonnement; }
    public function setDateAbonnement(\DateTimeInterface $dateAbonnement): self { $this->dateAbonnement = $dateAbonnement; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): self { $this->actif = $actif; return $this; }

    // ===== Méthodes utilitaires =====

    public function getNomComplet(): string
    {
        return $this->nom ?? $this->email;
    }

    public function getInitiales(): string
    {
        if ($this->nom) {
            $mots = explode(' ', $this->nom);
            $initiales = '';
            foreach ($mots as $mot) {
                if (!empty($mot)) {
                    $initiales .= strtoupper(substr($mot, 0, 1));
                }
            }
            return $initiales;
        }

        // Si pas de nom, utiliser les premières lettres de l'email
        return strtoupper(substr($this->email, 0, 2));
    }

    public function getDateAbonnementFormatted(string $format = 'd/m/Y'): string
    {
        return $this->dateAbonnement->format($format);
    }

    public function getDureeAbonnement(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->dateAbonnement);

        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            return $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        } else {
            return 'Aujourd\'hui';
        }
    }

    public function isNouvelAbonne(): bool
    {
        $now = new \DateTime();
        $interval = $now->diff($this->dateAbonnement);
        return $interval->days < 7; // Considéré comme nouveau si abonné il y a moins de 7 jours
    }

    public function desabonner(): self
    {
        $this->actif = false;
        return $this;
    }

    public function resilier(): self
    {
        $this->actif = false;
        return $this;
    }

    public function reactiver(): self
    {
        $this->actif = true;
        return $this;
    }

    public function getStatutLibelle(): string
    {
        return $this->actif ? 'Actif' : 'Inactif';
    }

    public function getDomaineEmail(): string
    {
        $parts = explode('@', $this->email);
        return count($parts) === 2 ? $parts[1] : 'Inconnu';
    }

    public function peutRecevoirNewsletter(): bool
    {
        return $this->actif;
    }

    public function __toString(): string
    {
        return $this->email . ($this->nom ? ' (' . $this->nom . ')' : '');
    }
}