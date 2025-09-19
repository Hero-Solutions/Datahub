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
}
