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

class AccessTokenRepository extends DocumentRepository implements AccessTokenRepositoryInterface
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(AccessToken::class));
    }

    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, $userIdentifier = null): AccessTokenEntityInterface
    {
        if (!$clientEntity instanceof Client) {
            throw new InvalidArgumentException('Expected instance of App\Document\Client.');
        }

        $user = $this->documentManager->getRepository(User::class)->find($userIdentifier);

        return new AccessToken(
            bin2hex(random_bytes(40)),
            (new DateTimeImmutable())->modify('+1 hour'),
            implode(' ', $scopes),
            $clientEntity,
            $user
        );
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $this->documentManager->persist($accessTokenEntity);
        $this->documentManager->flush();
    }

    public function revokeAccessToken($tokenId): void
    {
        $token = $this->documentManager->getRepository(AccessToken::class)->findOneBy(['token' => $tokenId]);

        if ($token) {
            $this->documentManager->remove($token);
            $this->documentManager->flush();
        }
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        $token = $this->documentManager->getRepository(AccessToken::class)->findOneBy(['token' => $tokenId]);

        return $token === null;
    }

    public function findOneByToken(string $token): ?AccessToken
    {
        return $this->documentManager->findOneBy(['token' => $token]);
    }

    public function removeExpiredTokens(): int
    {
        $expired = $this->documentManager->createQueryBuilder(AccessToken::class)
            ->remove()
            ->field('expiresAt')->lt(time())
            ->getQuery()
            ->execute();

        return $expired->getDeletedCount();
    }

    public function findByUserId(string $userId): array
    {
        return $this->documentManager->createQueryBuilder()
            ->field('user.$id')->equals(new ObjectId($userId))
            ->getQuery()
            ->execute()
            ->toArray();
    }
}
