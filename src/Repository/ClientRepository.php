<?php

namespace App\Repository;

use Doctrine\Bundle\MongoDBBundle\Repository\ServiceDocumentRepository;
use App\Document\Client;
use Doctrine\Persistence\ManagerRegistry;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;

class ClientRepository extends ServiceDocumentRepository implements ClientRepositoryInterface
{
    public function __construct(ManagerRegistry $registry) {
        parent::__construct($registry, Client::class);
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        return $this->findOneBy(['randomId' => $clientIdentifier]);
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        $client = $this->findOneBy(['randomId' => $clientIdentifier]);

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
        return $this->createQueryBuilder()
            ->getQuery()
            ->execute();
    }
}
