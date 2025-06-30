<?php

namespace App\Repository;

use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use App\Document\Client;
use Doctrine\ODM\MongoDB\DocumentManager;

class ClientRepository implements ClientRepositoryInterface
{
    private DocumentManager $dm;

    public function __construct(DocumentManager $dm) {
        $this->dm = $dm;
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        $client = $this->dm->getRepository(Client::class)->findOneBy(['identifier' => $clientIdentifier]);

        if (!$client) {
            return null;
        }

        return $client;
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        $client = $this->dm->getRepository(Client::class)->findOneBy(['identifier' => $clientIdentifier]);

        if (!$client) {
            return false;
        }

        if ($client->getSecret() !== $clientSecret) {
            return false;
        }

        if ($client->getAllowedGrants() && !in_array($grantType, $client->getAllowedGrants(), true)) {
            return false;
        }

        return true;
    }
}
