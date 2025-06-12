<?php

namespace App\Document;

use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Gedmo\Mapping\Annotation as Gedmo;
use JMS\Serializer\Annotation as Serializer;
use Hateoas\Configuration\Annotation as Hateoas;

#[ODM\Document(collection: "Sets", repositoryClass: "App\\Repository\\SetRepository")]
#[Serializer\XmlRoot("set")]
class Set
{
    #[ODM\Id]
    private string $id;

    #[ODM\Field(type: "date")]
    #[Gedmo\Timestampable(on: "create")]
    private \DateTimeImmutable $created;

    #[ODM\Field(type: "date")]
    #[Gedmo\Timestampable(on: "update")]
    private \DateTimeImmutable $updated;

    #[ODM\Field(type: "string")]
    private string $spec;

    #[ODM\Field(type: "string")]
    private string $name;

    public function __construct(string $spec, string $name)
    {
        $this->spec = $spec;
        $this->name = $name;
        $this->created = new \DateTimeImmutable();
        $this->updated = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id ?? null;
    }

    public function getCreated(): \DateTimeImmutable
    {
        return $this->created;
    }

    public function getUpdated(): \DateTimeImmutable
    {
        return $this->updated;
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
