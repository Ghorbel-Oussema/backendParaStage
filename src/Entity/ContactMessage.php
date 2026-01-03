<?php

namespace App\Entity;

use App\Repository\ContactMessageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
#[ORM\Table(name: 'contact_message')]
class ContactMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $nom;

    #[ORM\Column(type: "string", length: 255)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    private string $email;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $sujet = null;

    #[ORM\Column(type: "text")]
    #[Assert\NotBlank]
    private string $message;

    #[ORM\Column(type: "string", length: 20)]
    private string $statut = 'nouveau';

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = $nom; return $this; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): self { $this->email = $email; return $this; }

    public function getSujet(): ?string { return $this->sujet; }
    public function setSujet(?string $sujet): self { $this->sujet = $sujet; return $this; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): self { $this->message = $message; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function isNouveau(): bool
    {
        return $this->statut === 'nouveau';
    }

    public function isTraite(): bool
    {
        return $this->statut === 'traite';
    }

    public function isArchive(): bool
    {
        return $this->statut === 'archive';
    }

    public function getStatutLibelle(): string
    {
        $statuts = [
            'nouveau' => 'Nouveau',
            'traite' => 'Traité',
            'archive' => 'Archivé'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutCouleur(): string
    {
        $couleurs = [
            'nouveau' => 'primary',
            'traite' => 'success',
            'archive' => 'secondary'
        ];

        return $couleurs[$this->statut] ?? 'light';
    }

    public function getMessageAbrege(int $longueur = 100): string
    {
        if (strlen($this->message) <= $longueur) {
            return $this->message;
        }

        return substr($this->message, 0, $longueur) . '...';
    }

    public function getSujetComplet(): string
    {
        return $this->sujet ?? 'Sans sujet';
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y H:i'): string
    {
        return $this->createdAt->format($format);
    }

    public function getDureeDepuisCreation(): string
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);

        if ($interval->y > 0) {
            return $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
        } elseif ($interval->m > 0) {
            return $interval->m . ' mois';
        } elseif ($interval->d > 0) {
            return $interval->d . ' jour' . ($interval->d > 1 ? 's' : '');
        } elseif ($interval->h > 0) {
            return $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
        } elseif ($interval->i > 0) {
            return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
        } else {
            return 'À l\'instant';
        }
    }

    public function isRecent(): bool
    {
        $now = new \DateTime();
        $interval = $now->diff($this->createdAt);
        return $interval->h < 24; // Considéré comme récent si créé il y a moins de 24 heures
    }

    public function marquerCommeTraite(): self
    {
        $this->statut = 'traite';
        return $this;
    }

    public function marquerCommeArchive(): self
    {
        $this->statut = 'archive';
        return $this;
    }

    public function marquerCommeNouveau(): self
    {
        $this->statut = 'nouveau';
        return $this;
    }

    public function getInitiales(): string
    {
        $mots = explode(' ', $this->nom);
        $initiales = '';
        foreach ($mots as $mot) {
            if (!empty($mot)) {
                $initiales .= strtoupper(substr($mot, 0, 1));
            }
        }
        return $initiales ?: '?';
    }

    public function getDomaineEmail(): string
    {
        $parts = explode('@', $this->email);
        return count($parts) === 2 ? $parts[1] : 'Inconnu';
    }

    public function __toString(): string
    {
        return $this->nom . ' - ' . $this->getSujetComplet();
    }
}