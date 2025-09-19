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

    #[Annotations\Field(type: "date")]
    private ?DateTime $updated = null;

    #[Annotations\Field(type: "collection")]
    #[Annotations\Index(unique: true)]
    private array $recordIds = [];

    public function __construct()
    {
        $this->updated = new DateTime();
    }

    public function getId(): string
    {
        return $this->id;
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
}
