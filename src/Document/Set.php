<?php

namespace App\Document;

use App\Repository\SetRepository;
use DateTime;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Gedmo\Mapping\Annotation as Gedmo;
use JMS\Serializer\Annotation as Serializer;

#[ODM\Document(collection: "Sets", repositoryClass: SetRepository::class)]
#[Serializer\XmlRoot("set")]
class Set
{
    #[ODM\Id]
    private string $id;

    #[ODM\Field(type: "date")]
    #[Gedmo\Timestampable(on: "create")]
    private ?DateTime $created = null;

    #[ODM\Field(type: "date")]
    #[Gedmo\Timestampable(on: "update")]
    private ?DateTime $updated = null;

    #[ODM\Field(type: "string")]
    private string $spec;

    #[ODM\Field(type: "string")]
    private string $name;

    public function __construct(string $spec, string $name)
    {
        $this->spec = $spec;
        $this->name = $name;
        $this->created = new DateTime();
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
