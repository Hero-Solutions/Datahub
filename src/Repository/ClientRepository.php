<?php

namespace App\Repository;

use App\Document\Client;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;

class ClientRepository extends DocumentRepository implements ClientRepositoryInterface
{
    public function __construct(DocumentManager $documentManager) {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(Client::class));
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        return $this->findOneBy(['randomId' => $clientIdentifier]);
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        /** @var Client $client **/
        $client = $this->findOneBy(['randomId' => $clientIdentifier]);

        if (!$client) {
            return false;
        }

        if ($client->getSecret() !== $clientSecret) {
            return false;
        }

        if ($client->getAllowedGrantTypes() && !in_array($grantType, $client->getAllowedGrantTypes(), true)) {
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
        return $this->createQueryBuilder()
            ->getQuery()
            ->execute();
    }
}
