<?php

namespace App\Repository;

use Doctrine\ODM\MongoDB\DocumentManager;
use App\Document\Client;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;

class ClientRepository implements ClientRepositoryInterface
{
    private DocumentManager $documentManager;

    public function __construct(DocumentManager $documentManager) {
        $this->documentManager = $documentManager;
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        return $this->documentManager->getRepository(Client::class)->findOneBy(['randomId' => $clientIdentifier]);
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        $client = $this->documentManager->getRepository(Client::class)->findOneBy(['randomId' => $clientIdentifier]);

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

    /**
     * Return all stored users.
     *
     * @return iterable<Client>
     */
    public function getAll(): iterable
    {
        return $this->documentManager
            ->createQueryBuilder()
            ->getQuery()
            ->execute();
    }
}
