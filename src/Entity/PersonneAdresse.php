<?php

namespace App\Entity;

use App\Repository\PersonneAdresseRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PersonneAdresseRepository::class)]
#[ORM\Table(name: 'adresse')]
class PersonneAdresse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Personne::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: "RESTRICT")]
    private ?Personne $personne = null;

    #[ORM\Column(type: "string", length: 255)]
    private string $nomComplet;

    #[ORM\Column(type: "string", length: 20, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(type: "text")]
    private string $adresseLigne1;

    #[ORM\Column(type: "text", nullable: true)]
    private ?string $adresseLigne2 = null;

    #[ORM\Column(type: "string", length: 255)]
    private string $ville;

    #[ORM\Column(type: "string", length: 20, nullable: true)]
    private ?string $codePostal = null;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $gouvernorat = null;

    #[ORM\Column(type: "string", length: 100)]
    private string $pays = 'Tunisie';

    #[ORM\Column(type: "boolean")]
    private bool $estPrincipale = false;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: "datetime")]
    private \DateTimeInterface $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ===== Getters & Setters =====

    public function getId(): ?int { return $this->id; }

    public function getPersonne(): ?Personne { return $this->personne; }
    public function setPersonne(?Personne $personne): self { $this->personne = $personne; return $this; }

    public function getNomComplet(): string { return $this->nomComplet; }
    public function setNomComplet(string $nomComplet): self { $this->nomComplet = $nomComplet; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): self { $this->telephone = $telephone; return $this; }

    public function getAdresseLigne1(): string { return $this->adresseLigne1; }
    public function setAdresseLigne1(string $adresseLigne1): self { $this->adresseLigne1 = $adresseLigne1; return $this; }

    public function getAdresseLigne2(): ?string { return $this->adresseLigne2; }
    public function setAdresseLigne2(?string $adresseLigne2): self { $this->adresseLigne2 = $adresseLigne2; return $this; }

    public function getVille(): string { return $this->ville; }
    public function setVille(string $ville): self { $this->ville = $ville; return $this; }

    public function getCodePostal(): ?string { return $this->codePostal; }
    public function setCodePostal(?string $codePostal): self { $this->codePostal = $codePostal; return $this; }

    public function getGouvernorat(): ?string { return $this->gouvernorat; }
    public function setGouvernorat(?string $gouvernorat): self { $this->gouvernorat = $gouvernorat; return $this; }

    public function getPays(): string { return $this->pays; }
    public function setPays(string $pays): self { $this->pays = $pays; return $this; }

    public function isEstPrincipale(): bool { return $this->estPrincipale; }
    public function setEstPrincipale(bool $estPrincipale): self { $this->estPrincipale = $estPrincipale; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
    public function setCreatedAt(\DateTimeInterface $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeInterface { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeInterface $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    // ===== Méthodes utilitaires =====

    public function getAdresseComplete(): string
    {
        $adresse = $this->adresseLigne1;
        
        if ($this->adresseLigne2) {
            $adresse .= ', ' . $this->adresseLigne2;
        }
        
        $adresse .= ', ' . $this->ville;
        
        if ($this->codePostal) {
            $adresse .= ' ' . $this->codePostal;
        }
        
        if ($this->gouvernorat) {
            $adresse .= ', ' . $this->gouvernorat;
        }
        
        $adresse .= ', ' . $this->pays;
        
        return $adresse;
    }

    public function getAdresseCourte(): string
    {
        $adresse = $this->adresseLigne1;
        
        if ($this->adresseLigne2) {
            $adresse .= ', ' . $this->adresseLigne2;
        }
        
        $adresse .= ', ' . $this->ville;
        
        return $adresse;
    }

    public function getAdressePourLivraison(): string
    {
        $adresse = $this->nomComplet;
        
        if ($this->telephone) {
            $adresse .= ' - ' . $this->telephone;
        }
        
        $adresse .= "\n" . $this->getAdresseComplete();
        
        return $adresse;
    }

    public function isEnTunisie(): bool
    {
        return strtolower($this->pays) === 'tunisie';
    }

    public function getGouvernoratLibelle(): string
    {
        if ($this->gouvernorat === null) {
            return 'Non spécifié';
        }

        // Liste des gouvernorats tunisiens (vous pouvez compléter cette liste)
        $gouvernorats = [
            'tunis' => 'Tunis',
            'ariana' => 'Ariana',
            'ben arous' => 'Ben Arous',
            'mannouba' => 'Manouba',
            'bizerte' => 'Bizerte',
            'nabeul' => 'Nabeul',
            'beja' => 'Béja',
            'jendouba' => 'Jendouba',
            'zaghouan' => 'Zaghouan',
            'siliana' => 'Siliana',
            'kef' => 'Le Kef',
            'seliana' => 'Seliana',
            'kairouan' => 'Kairouan',
            'kasserine' => 'Kasserine',
            'sidi bouzid' => 'Sidi Bouzid',
            'sousse' => 'Sousse',
            'monastir' => 'Monastir',
            'mahdia' => 'Mahdia',
            'sfax' => 'Sfax',
            'gabes' => 'Gabès',
            'medenine' => 'Médenine',
            'tatouine' => 'Tataouine',
            'gafsa' => 'Gafsa',
            'tozeur' => 'Tozeur',
            'kebili' => 'Kébili'
        ];

        $gouvernoratKey = strtolower($this->gouvernorat);
        return $gouvernorats[$gouvernoratKey] ?? $this->gouvernorat;
    }

    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }

    public function getUpdatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->updatedAt->format($format);
    }

    public function peutEtrePrincipale(): bool
    {
        return !$this->estPrincipale;
    }

    public function estValidePourLivraison(): bool
    {
        return !empty($this->adresseLigne1) && 
               !empty($this->ville) && 
               !empty($this->nomComplet);
    }
}