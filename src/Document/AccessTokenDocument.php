<?php

namespace App\Document;

use DateTime;
use DateTimeInterface;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;

#[ODM\Document(collection: 'AccessToken')]
class AccessTokenDocument
{
    #[ODM\Id(strategy: 'NONE')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $clientIdentifier;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $userIdentifier = null;

    #[ODM\Field(type: 'collection')]
    private array $scopes = [];

    #[ODM\Field(type: 'date')]
    private DateTime $expiresAt;

    #[ODM\Field(type: 'bool')]
    private bool $revoked = false;

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getClientIdentifier(): string
    {
        return $this->clientIdentifier;
    }

    public function setClientIdentifier(string $clientIdentifier): void
    {
        $this->clientIdentifier = $clientIdentifier;
    }

    public function getUserIdentifier(): ?string
    {
        return $this->userIdentifier;
    }

    public function setUserIdentifier(?string $userIdentifier): void
    {
        $this->userIdentifier = $userIdentifier;
    }

    public function getScopes(): array
    {
        return $this->scopes;
    }

    public function setScopes(array $scopes): void
    {
        $this->scopes = $scopes;
    }

    public function getExpiresAt(): DateTime
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTimeInterface $expiresAt): void
    {
        if ($expiresAt instanceof DateTime) {
            $this->expiresAt = $expiresAt;
            return;
        }

        $this->expiresAt = new DateTime($expiresAt->format('Y-m-d H:i:s.u'), $expiresAt->getTimezone());
    }

    public function isRevoked(): bool
    {
        return $this->revoked;
    }

    public function setRevoked(bool $revoked): void
    {
        $this->revoked = $revoked;
    }
}
