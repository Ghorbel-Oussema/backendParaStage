<?php

namespace App\Entity;

use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Repository\PersonneRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PersonneRepository::class)]
class Personne implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups('personne:read')]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups('personne:read')]
    private ?string $firstname = null;

    #[ORM\Column(length: 50)]
    #[Groups('personne:read')]
    private ?string $name = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Groups('personne:read')]
    private ?int $age = null;

    #[ORM\Column]
    #[Groups('personne:read')]
    private ?int $phone = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $refreshToken = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $resetPasswordToken = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $resetPasswordTokenCreatedAt = null;
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups('personne:read')]
    private ?string $profileImage = null;


    // ----- GETTERS / SETTERS -----
    public function getId(): ?int
    {
        return $this->id;
    }
    public function getFirstname(): ?string
    {
        return $this->firstname;
    }
    public function setFirstname(string $firstname): static
    {
        $this->firstname = $firstname;
        return $this;
    }
    public function getName(): ?string
    {
        return $this->name;
    }
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }
    public function getAge(): ?int
    {
        return $this->age;
    }
    public function setAge(int $age): static
    {
        $this->age = $age;
        return $this;
    }
    public function getPhone(): ?int
    {
        return $this->phone;
    }
    public function setPhone(int $phone): static
    {
        $this->phone = $phone;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }
    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }
    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    public function getRefreshToken(): ?string
    {
        return $this->refreshToken;
    }
    public function setRefreshToken(?string $token): static
    {
        $this->refreshToken = $token;
        return $this;
    }

    // UserInterface requirements
    public function getUserIdentifier(): string
    {
        return $this->email;
    }
    public function eraseCredentials(): void {}



    public function getResetPasswordToken(): ?string
    {
        return $this->resetPasswordToken;
    }
    public function setResetPasswordToken(?string $token): self
    {
        $this->resetPasswordToken = $token;
        return $this;
    }

    public function getResetPasswordTokenCreatedAt(): ?\DateTimeInterface
    {
        return $this->resetPasswordTokenCreatedAt;
    }
    public function setResetPasswordTokenCreatedAt(?\DateTimeInterface $date): self
    {
        $this->resetPasswordTokenCreatedAt = $date;
        return $this;
    }
    public function getProfileImage(): ?string
    {
        return $this->profileImage;
    }

    public function setProfileImage(?string $profileImage): self
    {
        $this->profileImage = $profileImage;
        return $this;
    }
}
