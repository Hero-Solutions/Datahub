<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints;

class ProfileEditData
{
    #[Constraints\NotBlank]
    #[Constraints\Type('string')]
    private string $username;

    #[Constraints\NotBlank]
    #[Constraints\Type('string')]
    private string $firstName;

    #[Constraints\NotBlank]
    #[Constraints\Type('string')]
    private string $lastName;

    #[Constraints\NotBlank(message: 'Password cannot be empty', groups: ['Create'])]
    #[Constraints\Type('string')]
    private ?string $plainPassword = null;

    #[Constraints\NotBlank]
    #[Constraints\Email]
    private string $email;

    #[Constraints\Type('bool')]
    private bool $enabled = true;

    #[Constraints\Type('array')]
    private array $roles = [];

    #[Constraints\Type('string')]
    private ?string $confirmationToken = null;

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function getRoles(): array
    {
        return $this->roles ?: ['ROLE_CONSUMER'];
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getConfirmationToken(): ?string
    {
        return $this->confirmationToken;
    }

    public function setConfirmationToken(?string $confirmationToken): void
    {
        $this->confirmationToken = $confirmationToken;
    }
}
