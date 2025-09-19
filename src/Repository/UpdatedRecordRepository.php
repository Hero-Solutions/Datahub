<?php

namespace App\Repository;

use App\Document\UpdatedRecord;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

class UpdatedRecordRepository extends DocumentRepository
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(UpdatedRecord::class));
    }

    public function findOneByProperty(string $field, string $value): ?UpdatedRecord
    {
        return $this->createQueryBuilder()
            ->field($field)->equals($value)
            ->getQuery()
            ->getSingleResult();
    }
}
