<?php

namespace App\Repository;

use App\Security\AccessToken;
use Doctrine\ODM\MongoDB\DocumentManager;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use Psr\Log\LoggerInterface;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    public function __construct(
        private DocumentManager $documentManager,
        private LoggerInterface $logger
    ) {}

    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, $userIdentifier = null): AccessTokenEntityInterface
    {
        $user = null;
        if ($userIdentifier instanceof UserEntityInterface) {
            $user = $userIdentifier;
        }

        $token = new AccessToken($clientEntity, $user);

        foreach ($scopes as $scope) {
            $token->addScope($scope);
        }

        return $token;
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $this->logger->info('persistNewAccessToken called', [
            'id' => $accessTokenEntity->getIdentifier(),
            'client' => $accessTokenEntity->getClient()->getIdentifier(),
            'user' => $accessTokenEntity->getUserIdentifier(),
            'expires' => $accessTokenEntity->getExpiryDateTime()?->format('c'),
        ]);
        $this->documentManager->persist($accessTokenEntity);
        $this->documentManager->flush();
    }

    public function revokeAccessToken($tokenId): void
    {
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        return false;
    }
}
