<?php

namespace App\Document;

use App\Repository\RefreshTokenRepository;
use DateTimeImmutable;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;

#[ODM\Document(collection: 'RefreshToken', repositoryClass: RefreshTokenRepository::class)]
class RefreshToken implements RefreshTokenEntityInterface
{
    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $token;

    #[ODM\Field(type: 'int')]
    private int $expiresAt;

    #[ODM\Field(type: 'bool')]
    private bool $revoked;

    #[ODM\Field(type: 'string')]
    private string $scope;

    #[ODM\ReferenceOne(targetDocument: Client::class, inversedBy: 'accessTokens')]
    private Client $client;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private User $user;

    #[ODM\ReferenceOne(targetDocument: AccessToken::class)]
    private AccessToken $accessToken;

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

    public function isRevoked(): bool
    {
        return $this->revoked;
    }

    public function revoke(): void
    {
        $this->revoked = true;
    }

    public function getIdentifier(): string
    {
        return $this->token;
    }

    public function setIdentifier($identifier): void
    {
        $this->token = $identifier;
    }

    public function getExpiryDateTime(): DateTimeImmutable
    {
        $expiresAt = new DateTimeImmutable();
        $expiresAt->setTimestamp($this->expiresAt);
        return $expiresAt;
    }

    public function setExpiryDateTime(DateTimeImmutable $dateTime): void
    {
        $this->expiresAt = $dateTime->getTimestamp();
    }

    public function setAccessToken(AccessTokenEntityInterface $accessToken): void
    {
        if($accessToken instanceof AccessToken) {
            $this->accessToken = $accessToken;
        }
    }

    public function getAccessToken(): AccessToken
    {
        return $this->accessToken;
    }
}
