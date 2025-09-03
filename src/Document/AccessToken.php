<?php

namespace App\Document;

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

    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $token;

    #[ODM\Field(type: 'int')]
    private int $expiresAt;

    #[ODM\Field(type: 'string')]
    private string $scope;

    #[ODM\ReferenceOne(targetDocument: Client::class, inversedBy: 'accessTokens')]
    private ?Client $client = null;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private ?User $user = null;

    private array $scopeEntities;

    public function __construct(Client $client, ?User $user = null, $scope = '')
    {
        $this->client = $client;
        $this->user = $user;
        $this->scope = $scope;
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

    public function getClient(): ClientEntityInterface
    {
        return $this->client;
    }

    public function setClient(ClientEntityInterface $client): void
    {
        if($client instanceof Client) {
            $this->client = $client;
        }
    }

    public function getUser(): UserEntityInterface
    {
        return $this->user;
    }

    public function setUser(UserEntityInterface $user): void
    {
        if($user instanceof User) {
            $this->user = $user;
        }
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

    public function setUserIdentifier($identifier): void
    {
        //Method stub, unused
    }

    public function getUserIdentifier(): string
    {
        return $this->user->getUserIdentifier() ?? '';
    }

    public function addScope(ScopeEntityInterface $scope): void
    {
        $this->scope = empty($this->scope) ? $scope->getIdentifier() : $this->scope . ' ' . $scope->getIdentifier();
    }

    public function getScopes(): array
    {
        return explode(' ', $this->scope);
    }
}
