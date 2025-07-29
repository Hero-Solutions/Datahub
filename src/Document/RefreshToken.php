<?php

namespace App\Document;

use App\Repository\RefreshTokenRepository;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'RefreshToken', repositoryClass: RefreshTokenRepository::class)]
class RefreshToken
{
    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $token;

    #[ODM\Field(type: 'int')]
    private int $expiresAt;

    #[ODM\Field(type: 'string')]
    private string $scope;

    #[ODM\ReferenceOne(targetDocument: Client::class, inversedBy: 'accessTokens')]
    private Client $client;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private User $user;

    public function __construct(
        string $token,
        int $expiresAt,
        string $scope,
        Client $client,
        User $user
    ) {
        $this->token = $token;
        $this->expiresAt = $expiresAt;
        $this->scope = $scope;
        $this->client = $client;
        $this->user = $user;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function setToken(string $token): void
    {
        $this->token = $token;
    }

    public function getExpiresAt(): int
    {
        return $this->expiresAt;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function setScope(string $scope): void
    {
        $this->scope = $scope;
    }

    public function setExpiresAt(int $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function setClient(Client $client): void
    {
        $this->client = $client;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): void
    {
        $this->user = $user;
    }
}
