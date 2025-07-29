<?php

namespace App\Repository;

use App\Document\Client;
use App\Document\RefreshToken;
use Doctrine\Bundle\MongoDBBundle\Repository\ServiceDocumentRepository;
use Doctrine\Persistence\ManagerRegistry;
use MongoDB\BSON\ObjectId;

class RefreshTokenRepository extends ServiceDocumentRepository
{
    public function __construct(ManagerRegistry $registry) {
        parent::__construct($registry, RefreshToken::class);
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
