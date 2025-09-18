<?php

namespace App\Document;

use App\Repository\SetRepository;
use DateTime;
use Doctrine\ODM\MongoDB\Mapping\Annotations;
use JMS\Serializer\Annotation as Serializer;

#[Annotations\Document(collection: "Sets", repositoryClass: SetRepository::class)]
#[Serializer\XmlRoot("set")]
#[Annotations\HasLifecycleCallbacks]
class Set
{
    #[Annotations\Id]
    private string $id;

    #[Annotations\Field(type: "date")]
    private ?DateTime $created = null;

    #[Annotations\Field(type: "date")]
    private ?DateTime $updated = null;

    #[Annotations\Field(type: "string")]
    private string $spec;

    #[Annotations\Field(type: "string")]
    private string $name;

    public function __construct(string $spec, string $name)
    {
        $this->spec = $spec;
        $this->name = $name;
    }

    #[Annotations\PrePersist]
    public function prePersist(): void
    {
        $now = new DateTime();
        $this->created ??= $now;
        $this->updated = $now;
    }

    #[Annotations\PreUpdate]
    public function preUpdate(): void
    {
        $this->updated = new DateTime();
    }

    public function getId(): ?string
    {
        return $this->id ?? null;
    }

    public function getCreated(): DateTime
    {
        return $this->created;
    }

    public function getUpdated(): DateTime
    {
        return $this->updated ?? $this->created;
    }

    public function getSpec(): string
    {
        return $this->spec;
    }

    public function setSpec(string $spec): void
    {
        $this->spec = $spec;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
