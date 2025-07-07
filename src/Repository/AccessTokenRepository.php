<?php

namespace App\Repository;

use App\Document\AccessToken;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use MongoDB\BSON\ObjectId;

class AccessTokenRepository extends DocumentRepository
{
    public function findOneByToken(string $token): ?AccessToken
    {
        return $this->findOneBy(['token' => $token]);
    }

    public function removeExpiredTokens(): int
    {
        $expired = $this->createQueryBuilder()
            ->remove()
            ->field('expiresAt')->lt(new \DateTime())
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
