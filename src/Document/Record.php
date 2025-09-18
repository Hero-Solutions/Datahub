<?php

namespace App\Document;

use App\Repository\RecordRepository;
use Doctrine\ODM\MongoDB\Mapping\Annotations;
use JMS\Serializer\Annotation\XmlRoot;
use JMS\Serializer\Annotation\Groups;
use Hateoas\Configuration\Annotation\Relation;
use Hateoas\Configuration\Annotation\Exclusion;
use DateTime;

#[Annotations\Document(collection: "Records", repositoryClass: RecordRepository::class)]
#[XmlRoot("record")]
#[Relation(
    "self",
    href: "expr('/api/v1/data/' ~ object.getUrlEncodedPrimaryRecordId())",
    exclusion: new Exclusion(groups: ["json", "xml"])
)]
#[Annotations\HasLifecycleCallbacks]
class Record
{
    #[Annotations\Id]
    private string $id;

    #[Annotations\Field(type: "date")]
    private ?DateTime $created = null;

    #[Annotations\Field(type: "date")]
    private ?DateTime $updated = null;

    #[Annotations\Field(type: "collection")]
    private array $sets = [];

    #[Annotations\Field(type: "string")]
    #[Groups(["json"])]
    private string|array|null $json = null;

    #[Annotations\Field(type: "string")]
    #[Groups(["xml"])]
    private ?string $raw = null;

    #[Annotations\Field(type: "collection")]
    #[Annotations\Index(unique: true)]
    private array $recordIds = [];

    #[Annotations\Field(type: "collection")]
    #[Annotations\Index]
    private array $objectIds = [];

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

    public function getJson(): string|array|null
    {
        return $this->json ? json_decode($this->json) : null;
    }

    public function setJson(string|array|null $json): void
    {
        $this->json = $json;
    }

    public function convertJsonToArray(): void
    {
        $this->json = is_string($this->json) ? json_decode($this->json, true) : $this->json;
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
