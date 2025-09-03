<?php

namespace App\Repository;

use App\Document\AccessToken;
use App\Document\Client;
use App\Document\Record;
use App\Document\User;
use DateTimeImmutable;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use InvalidArgumentException;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use MongoDB\BSON\ObjectId;
use Psr\Log\LoggerInterface;

class AccessTokenRepository extends DocumentRepository implements AccessTokenRepositoryInterface
{
    private LoggerInterface $logger;

    public function __construct(DocumentManager $documentManager, LoggerInterface $logger)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(AccessToken::class));
        $this->logger = $logger;
    }

    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, $userIdentifier = null): AccessTokenEntityInterface
    {
        if (!$clientEntity instanceof Client) {
            throw new InvalidArgumentException('Expected instance of App\Document\Client.');
        }

        $user = $this->getDocumentManager()->getRepository(User::class)->find($userIdentifier);

        return new AccessToken($clientEntity, $user, implode(' ', $scopes));
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $this->logger->info('Persisting new JWT access token', [
            'token_string' => (string)$accessTokenEntity,
            'expires_at' => $accessTokenEntity->getExpiryDateTime()->format('Y-m-d H:i:s'),
            'client_id' => $accessTokenEntity->getClient()->getIdentifier(),
            'user' => $accessTokenEntity->getUserIdentifier(),
        ]);

        $this->getDocumentManager()->persist($accessTokenEntity);
        $this->getDocumentManager()->flush();
    }

    public function revokeAccessToken($tokenId): void
    {
        $token = $this->getDocumentManager()->getRepository(AccessToken::class)->findOneBy(['token' => $tokenId]);

        if ($token) {
            $this->getDocumentManager()->remove($token);
            $this->getDocumentManager()->flush();
        }
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        $token = $this->getDocumentManager()->getRepository(AccessToken::class)->findOneBy(['token' => $tokenId]);

        return $token === null;
    }

    public function findOneByToken(string $token): ?AccessToken
    {
        return $this->getDocumentManager()->getRepository(AccessToken::class)->findOneBy(['token' => $token]);
    }

    public function removeExpiredTokens(): int
    {
        $expired = $this->getDocumentManager()->createQueryBuilder(AccessToken::class)
            ->remove()
            ->field('expiresAt')->lt(time())
            ->getQuery()
            ->execute();

        return $expired->getDeletedCount();
    }

    public function findByUserId(string $userId): array
    {
        return $this->getDocumentManager()->createQueryBuilder()
            ->field('user.$id')->equals(new ObjectId($userId))
            ->getQuery()
            ->execute()
            ->toArray();
    }
}
