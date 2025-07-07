<?php

namespace App\Document;

use App\Repository\AccessTokenRepository;
use DateTime;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'access_tokens', repositoryClass: AccessTokenRepository::class)]
class AccessToken
{
    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $token;

    #[ODM\Field(type: 'date')]
    private DateTime $expiresAt;

    #[ODM\ReferenceOne(targetDocument: Client::class, inversedBy: 'accessTokens')]
    private Client $client;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private UserInterface $user;

    public function __construct(
        string $token,
        DateTime $expiresAt,
        Client $client,
        UserInterface $user
    ) {
        $this->token = $token;
        $this->expiresAt = $expiresAt;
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

    public function getExpiresAt(): \DateTime
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTime $expiresAt): void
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

    public function getUser(): UserInterface
    {
        return $this->user;
    }

    public function setUser(UserInterface $user): void
    {
        $this->user = $user;
    }
}
