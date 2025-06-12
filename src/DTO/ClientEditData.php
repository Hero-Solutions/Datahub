<?php

namespace App\DTO;

use App\Document\User;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints\Callback;

class ClientEditData
{
    #[Assert\NotBlank]
    #[Assert\Type(type: 'alnum', message: 'The value {{ value }} should only consist of alphanumeric characters.')]
    private string $applicationName;

    #[Assert\Type('string')]
    private ?string $redirectUris = null;

    #[Assert\NotBlank]
    #[Assert\Type('array')]
    private array $allowedGrantTypes = [];

    private ?User $user = null;

    public function getApplicationName(): string
    {
        return $this->applicationName;
    }

    public function setApplicationName(string $applicationName): void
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

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
    }
}
