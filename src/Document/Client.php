<?php

namespace App\Document;

use App\Repository\ClientRepository;
use DateTime;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Gedmo\Mapping\Annotation;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ODM\Document(collection: 'Client', repositoryClass: ClientRepository::class)]
class Client implements ClientEntityInterface
{
    #[ODM\Id(strategy: 'AUTO')]
    private string $id;

    #[ODM\Field(type: 'string')]
    private string $randomId;

    #[ODM\Field(type: 'collection', nullable: true)]
    private ?array $redirectUris = [];

    #[ODM\Field(type: 'string')]
    private string $secret;

    #[ODM\Field(type: 'collection')]
    private array $allowedGrantTypes = [];

    #[Annotation\Timestampable(on: 'create')]
    #[ODM\Field(type: 'date')]
    private ?DateTime $createdAt = null;

    #[Annotation\Timestampable(on: 'update')]
    #[ODM\Field(type: 'date')]
    private ?DateTime $updatedAt = null;

    #[ODM\Field(type: 'string')]
    private string $externalId;

    #[ODM\Field(type: 'string', nullable: true)]
    private ?string $applicationName = null;

    #[ODM\ReferenceOne(targetDocument: User::class)]
    private ?UserInterface $user = null;

    public function __construct()
    {
        $this->randomId = bin2hex(random_bytes(16));
        $this->secret = bin2hex(random_bytes(32));
        $this->externalId = substr(md5(uniqid()), 0, 6);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRandomId(): string
    {
        return $this->randomId;
    }

    public function getSecret(): string
    {
        return $this->secret;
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

    public function getRedirectUris(): ?array
    {
        return $this->redirectUris;
    }

    public function setRedirectUris(?array $redirectUris): void
    {
        $this->redirectUris = $redirectUris;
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
        return $this->randomId;
    }

    public function getIdentifier(): string
    {
        return $this->randomId;
    }

    public function getName(): string
    {
        return $this->applicationName;
    }

    public function getRedirectUri(): string
    {
        return !empty($this->redirectUris) ? $this->redirectUris[0] : '';
    }

    public function isConfidential(): bool
    {
        return true;
    }
}
