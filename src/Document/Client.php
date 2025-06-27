<?php

namespace App\Document;

use DateTime;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Gedmo\Mapping\Annotation;
use Symfony\Component\Security\Core\User\UserInterface;

#[ODM\Document(collection: 'Client', repositoryClass: 'App\Repository\ClientRepository')]
class Client
{
    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $externalId;

    #[ODM\Field(type: 'string')]
    private string $clientId;

    #[ODM\Field(type: 'string')]
    private string $clientSecret;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $applicationName = null;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private ?UserInterface $user = null;

    #[ODM\Field(type: 'collection', nullable: true)]
    private ?array $redirectUris = [];

    #[ODM\Field(type: 'collection')]
    private array $allowedGrantTypes = [];

    #[Annotation\Timestampable(on: 'create')]
    #[ODM\Field(type: 'date')]
    private ?DateTime $createdAt = null;

    #[Annotation\Timestampable(on: 'update')]
    #[ODM\Field(type: 'date')]
    private ?DateTime $updatedAt = null;

    public function __construct()
    {
        $this->clientId = bin2hex(random_bytes(16));
        $this->clientSecret = bin2hex(random_bytes(32));
        $this->externalId = substr(md5(uniqid()), 0, 6);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getClientSecret(): string
    {
        return $this->clientSecret;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function setApplicationName(?string $name): void
    {
        $this->applicationName = $name;
    }

    public function getApplicationName(): ?string
    {
        return $this->applicationName;
    }

    public function setUser(?UserInterface $user): void
    {
        $this->user = $user;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function setRedirectUris(?array $uris): void
    {
        $this->redirectUris = $uris;
    }

    public function getRedirectUris(): ?array
    {
        return $this->redirectUris;
    }

    public function setAllowedGrantTypes(array $grantTypes): void
    {
        $this->allowedGrantTypes = $grantTypes;
    }

    public function getAllowedGrantTypes(): array
    {
        return $this->allowedGrantTypes;
    }

    public function setCreatedAt(DateTime $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getCreatedAt(): ?DateTime
    {
        return $this->createdAt;
    }

    public function setUpdatedAt(DateTime $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function getUpdatedAt(): ?DateTime
    {
        return $this->updatedAt;
    }

    public function getPublicId(): string
    {
        return $this->clientId;
    }
}
