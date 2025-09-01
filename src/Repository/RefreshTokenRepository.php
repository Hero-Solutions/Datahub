<?php

namespace App\Repository;

use App\Document\RefreshToken;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;
use MongoDB\BSON\ObjectId;

class RefreshTokenRepository extends DocumentRepository implements RefreshTokenRepositoryInterface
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

    public function getNewRefreshToken(): RefreshToken
    {
        return new RefreshToken();
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $this->getDocumentManager()->persist($refreshTokenEntity);
        $this->getDocumentManager()->flush();
    }

    public function revokeRefreshToken($tokenId): void
    {
        $token = $this->findOneBy(['token' => $tokenId]);
        if ($token instanceof RefreshToken) {
            $token->revoke();
            $this->getDocumentManager()->flush();
        }
    }

    public function isRefreshTokenRevoked($tokenId): bool
    {
        $token = $this->findOneBy(['token' => $tokenId]);
        if (!$token) {
            return true;
        }

        return $token->isRevoked();
    }
}
