<?php

namespace App\Document;

use App\Repository\UpdatedRecordRepository;
use Doctrine\ODM\MongoDB\Mapping\Annotations;
use DateTime;

#[Annotations\Document(collection: "UpdatedRecords", repositoryClass: UpdatedRecordRepository::class)]
class UpdatedRecord
{
    #[Annotations\Id]
    private string $id;

    #[Annotations\Field(type: "string")]
    private string $prefix;

    #[Annotations\Field(type: "date")]
    private ?DateTime $updated = null;

    #[Annotations\Field(type: "collection")]
    #[Annotations\Index(unique: true)]
    private array $recordIds = [];

    #[Annotations\Field(type: "collection")]
    #[Annotations\Index]
    private array $objectIds = [];

    public function __construct(string $prefix)
    {
        $this->prefix = $prefix;
        $this->updated = new DateTime();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function setPrefix(string $prefix): void
    {
        $this->prefix = $prefix;
    }

    public function getUpdated(): DateTime
    {
        return $this->updated;
    }

    public function setUpdated(): void
    {
        $this->updated = new DateTime();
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

    public function setObjectIds(array $objectIds): void
    {
        $this->objectIds = $objectIds;
    }
}
