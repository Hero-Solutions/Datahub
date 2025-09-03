<?php

namespace App\Security;

use DateTimeImmutable;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\UserEntityInterface;

class AccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;

    private ?ClientEntityInterface $client = null;
    private ?UserEntityInterface $user = null;
    private array $scopes = [];

    private ?string $identifier = null;
    private ?DateTimeImmutable $expiryDateTime = null;
    private ?string $userIdentifier = null;

    public function __construct(ClientEntityInterface $client, ?UserEntityInterface $user = null)
    {
        $this->client = $client;
        $this->user   = $user;

        if ($user !== null) {
            $this->userIdentifier = $user->getUserIdentifier();
        }
    }

    public function getClient(): ClientEntityInterface
    {
        return $this->client;
    }

    public function setClient(ClientEntityInterface $client): void
    {
        $this->client = $client;
    }

    public function getUser(): ?UserEntityInterface
    {
        return $this->user;
    }

    public function setUser(?UserEntityInterface $user): void
    {
        $this->user = $user;

        if ($user !== null) {
            $this->userIdentifier = $user->getUserIdentifier();
        }
    }

    public function addScope(ScopeEntityInterface $scope): void
    {
        $this->scopes[] = $scope;
    }

    public function getScopes(): array
    {
        return $this->scopes;
    }

    public function getExpiryDateTime(): DateTimeImmutable
    {
        return $this->expiryDateTime;
    }

    public function setExpiryDateTime(DateTimeImmutable $dateTime): void
    {
        $this->expiryDateTime = $dateTime;
    }

    public function getIdentifier(): string
    {
        return $this->identifier ?? '';
    }

    public function setIdentifier($identifier): void
    {
        $this->identifier = (string) $identifier;
    }

    public function getUserIdentifier(): ?string
    {
        return $this->userIdentifier;
    }

    public function setUserIdentifier($identifier): void
    {
        $this->userIdentifier = (string) $identifier;
    }
}
