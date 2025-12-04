<?php

namespace App\Security;

use App\Document\Client;
use App\Document\User;
use App\Repository\AccessTokenRepository;
use DateTimeImmutable;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;
use League\OAuth2\Server\Entities\UserEntityInterface;

#[ODM\Document(collection: 'AccessToken', repositoryClass: AccessTokenRepository::class)]
class AccessToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait;

    #[ODM\ReferenceOne(targetDocument: Client::class)]
    private ?ClientEntityInterface $client = null;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private ?UserEntityInterface $user = null;
    private array $scopes = [];

    #[ODM\Field(type: 'string')]
    private string $scope;

    #[ODM\Field(type: 'string')]
    private ?string $identifier = null;

    #[ODM\Field(type: 'date')]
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
        $this->scope = implode(' ', $this->scopes);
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
