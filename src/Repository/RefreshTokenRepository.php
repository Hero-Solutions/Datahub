<?php

namespace App\Repository;

use App\Document\RefreshToken;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use MongoDB\BSON\ObjectId;

class RefreshTokenRepository extends DocumentRepository
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(RefreshToken::class));
    }

    public function findOneByToken(string $token): ?RefreshToken
    {
        return $this->findOneBy(['token' => $token]);
    }

    public function removeExpiredTokens(): int
    {
        $expired = $this->createQueryBuilder()
            ->remove()
            ->field('expiresAt')->lt(time())
            ->getQuery()
            ->execute();

        return $expired->getDeletedCount();
    }

    public function findByUserId(string $userId): array
    {
        return $this->createQueryBuilder()
            ->field('user.$id')->equals(new ObjectId($userId))
            ->getQuery()
            ->execute()
            ->toArray();
    }
}
