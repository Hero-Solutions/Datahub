<?php

namespace App\Security;

use DateTimeImmutable;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\UserEntityInterface;

class RefreshToken implements RefreshTokenEntityInterface
{
    private ?ClientEntityInterface $client = null;
    private ?UserEntityInterface $user = null;

    private ?string $identifier = null;
    private ?DateTimeImmutable $expiryDateTime = null;
    private ?AccessTokenEntityInterface $accessToken = null;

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
        $this->identifier = $identifier;
    }

    public function setAccessToken(AccessTokenEntityInterface $accessToken): void
    {
        $this->accessToken = $accessToken;
    }

    public function getAccessToken(): AccessTokenEntityInterface
    {
        return $this->accessToken;
    }
}
