<?php

namespace App\Repository;

use App\Document\AccessTokenDocument;
use Doctrine\ODM\MongoDB\DocumentManager;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use App\Security\AccessToken;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    public function __construct(private DocumentManager $documentManager)
    {
    }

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
        $doc = new AccessTokenDocument();
        $doc->setId($accessTokenEntity->getIdentifier());
        $doc->setClientIdentifier($accessTokenEntity->getClient()->getIdentifier());
        $doc->setUserIdentifier($accessTokenEntity->getUserIdentifier());
        $doc->setScopes(array_map(fn(ScopeEntityInterface $s) => $s->getIdentifier(), $accessTokenEntity->getScopes()));
        $doc->setExpiresAt($accessTokenEntity->getExpiryDateTime());
        $doc->setRevoked(false);

        $this->documentManager->persist($doc);
        $this->documentManager->flush();
    }

    public function revokeAccessToken($tokenId): void
    {
        $doc = $this->documentManager->getRepository(AccessTokenDocument::class)->find($tokenId);
        if ($doc) {
            $doc->setRevoked(true);
            $this->documentManager->flush();
        }
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        $doc = $this->documentManager->getRepository(AccessTokenDocument::class)->find($tokenId);
        return !$doc || $doc->isRevoked();
    }
}
