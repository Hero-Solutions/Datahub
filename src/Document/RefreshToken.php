<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @ODM\Document(collection="refresh_tokens")
 */
class RefreshToken
{
    /**
     * @ODM\Id(strategy="AUTO")
     */
    private string $id;

    /**
     * @ODM\Field(type="string")
     */
    private string $token;

    /**
     * @ODM\Field(type="date")
     */
    private \DateTime $expiresAt;

    /**
     * @ODM\ReferenceOne(targetDocument=Client::class, inversedBy="refreshTokens")
     */
    private Client $client;

    /**
     * @ODM\ReferenceOne(targetDocument=User::class)
     */
    private UserInterface $user;

    // Getters and setters

    public function getId(): string
    {
        return $this->id;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function setToken(string $token): self
    {
        $this->token = $token;
        return $this;
    }

    public function getExpiresAt(): \DateTime
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTime $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function setClient(Client $client): self
    {
        $this->client = $client;
        return $this;
    }

    public function getUser(): UserInterface
    {
        return $this->user;
    }

    public function setUser(UserInterface $user): self
    {
        $this->user = $user;
        return $this;
    }
}
