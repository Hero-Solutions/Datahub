<?php

namespace App\DTO;

use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints\Callback;

class ProfileCreateData
{
    public function __construct(
        private readonly DocumentRepository $repository
    ) {}

    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^[a-zA-Z0-9]+$/',
        message: 'The value "{{ value }}" should only consist of alphanumeric characters.'
    )]
    private ?string $username = null;

    #[Assert\NotBlank]
    private ?string $firstName = null;

    #[Assert\NotBlank]
    private ?string $lastName = null;

    private ?string $password = null;

    #[Assert\NotBlank(message: 'Password cannot be empty', groups: ['Create'])]
    private ?string $plainPassword = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    private ?string $email = null;

    private ?bool $enabled = null;

    private ?string $confirmationToken = null;

    private array $roles = [];

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getEnabled(): ?bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function getConfirmationToken(): ?string
    {
        return $this->confirmationToken;
    }

    public function setConfirmationToken(?string $confirmationToken): void
    {
        $this->confirmationToken = $confirmationToken;
    }

    public function getRoles(): array
    {
        return $this->roles ?: ['ROLE_CONSUMER'];
    }

    public function setRoles(array $roles): void
    {
        if (!in_array('ROLE_CONSUMER', $roles, true)) {
            $roles[] = 'ROLE_CONSUMER';
        }

        $this->roles = $roles;
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->email && $this->repository->findOneBy(['email' => $this->email])) {
            $context->buildViolation('A user with this email address already exists.')
                ->atPath('email')
                ->addViolation();
        }

        if ($this->username && $this->repository->findOneBy(['username' => $this->username])) {
            $context->buildViolation('A user with this username already exists.')
                ->atPath('username')
                ->addViolation();
        }
    }
}
