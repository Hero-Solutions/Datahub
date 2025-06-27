<?php

namespace App\DTO;

use App\Document\User;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * DTO voor het aanmaken van een OAuth Client
 */
class ClientCreateData
{
    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^[a-zA-Z0-9\s\-_\.\(\)]+$/',
        message: 'De applicatienaam mag enkel alfanumerieke tekens bevatten.'
    )]
    private ?string $applicationName = null;

    #[Assert\Type('string')]
    private ?string $redirectUris = '';

    #[Assert\NotBlank]
    #[Assert\Type('array')]
    private array $allowedGrantTypes = [];

    private ?User $user = null;

    public function getApplicationName(): ?string
    {
        return $this->applicationName;
    }

    public function setApplicationName(?string $applicationName): void
    {
        $this->applicationName = $applicationName;
    }

    public function getRedirectUris(): ?string
    {
        return $this->redirectUris;
    }

    public function setRedirectUris(?string $redirectUris): void
    {
        $this->redirectUris = $redirectUris;
    }

    public function getAllowedGrantTypes(): array
    {
        return $this->allowedGrantTypes;
    }

    public function setAllowedGrantTypes(array $allowedGrantTypes): void
    {
        $this->allowedGrantTypes = $allowedGrantTypes;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }
}
