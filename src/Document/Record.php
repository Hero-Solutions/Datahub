<?php

namespace App\Document;

use App\Repository\RecordRepository;
use Doctrine\ODM\MongoDB\Mapping\Annotations as ODM;
use Gedmo\Mapping\Annotation;
use JMS\Serializer\Annotation\XmlRoot;
use JMS\Serializer\Annotation\Groups;
use Hateoas\Configuration\Annotation\Relation;
use Hateoas\Configuration\Annotation\Exclusion;
use DateTime;

#[ODM\Document(collection: "Records", repositoryClass: RecordRepository::class)]
#[XmlRoot("record")]
#[Relation(
    "self",
    href: "expr('/api/v1/data/' ~ object.getUrlEncodedPrimaryRecordId())",
    exclusion: new Exclusion(groups: ["json", "xml"])
)]
class Record
{
    #[ODM\Id]
    private string $id;

    #[ODM\Field(type: "date")]
    #[Annotation\Timestampable(on: "create")]
    private ?DateTime $created = null;

    #[ODM\Field(type: "date")]
    #[Annotation\Timestampable(on: "update")]
    private ?DateTime $updated = null;

    #[ODM\Field(type: "collection")]
    private array $sets = [];

    #[ODM\Field(type: "string")]
    #[Groups(["json"])]
    private ?string $json = null;

    #[ODM\Field(type: "string")]
    #[Groups(["xml"])]
    private ?string $raw = null;

    #[ODM\Field(type: "collection")]
    #[ODM\Index(unique: true)]
    private array $recordIds = [];

    #[ODM\Field(type: "collection")]
    #[ODM\Index]
    private array $objectIds = [];

    #[ODM\PostLoad]
    public function onPostLoad(): void
    {
        $this->json = json_decode($this->json, true);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCreated(): DateTime
    {
        return $this->created;
    }

    public function getUpdated(): DateTime
    {
        return $this->updated ?? $this->created;
    }

    public function getSets(): array
    {
        return $this->sets;
    }

    public function setSets(array $sets): void
    {
        $this->sets = $sets;
    }

    public function getJson(): ?string
    {
        return $this->json;
    }

    public function setJson(?string $json): void
    {
        $this->json = $json;
    }

    public function getRaw(): ?string
    {
        return $this->raw;
    }

    public function setRaw(?string $raw): void
    {
        $this->raw = $raw;
    }

    public function getRecordIds(): array
    {
        return $this->recordIds;
    }

    public function setRecordIds(array $ids): void
    {
        $this->recordIds = $ids;
    }

    public function getObjectIds(): array
    {
        return $this->objectIds;
    }

    public function setObjectIds(array $ids): void
    {
        $this->objectIds = $ids;
    }

    public function getUrlEncodedPrimaryRecordId(): string
    {
        return isset($this->recordIds[0]) ? urlencode($this->recordIds[0]) : '';
    }
}
