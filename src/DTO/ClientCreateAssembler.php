<?php

namespace App\DTO;

use App\Document\Client;
use Doctrine\ODM\MongoDB\DocumentManager;
use LogicException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class ClientCreateAssembler
{
    private DocumentManager $dm;
    private TokenStorageInterface $tokenStorage;

    public function __construct(TokenStorageInterface $tokenStorage, DocumentManager $dm)
    {
        $this->dm = $dm;
        $this->tokenStorage = $tokenStorage;
    }

    public function createDTO(Client $client): ClientCreateData
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        if (!$user instanceof UserInterface) {
            throw new LogicException('No authenticated user found.');
        }

        $repository = $this->dm->getRepository(Client::class);

        $clientCreateData = new ClientCreateData($repository);

        $clientCreateData->setApplicationName($client->getApplicationName());
        $redirectUris = $client->getRedirectUris();
        $redirectUris = array_shift($redirectUris);
        $clientCreateData->setRedirectUris($redirectUris);
        $clientCreateData->setAllowedGrantTypes($client->getAllowedGrantTypes());
        $clientCreateData->setUser($user);

        return $clientCreateData;
    }

    public function updateProfile(Client $client, ClientCreateData $clientCreateData): Client
    {
        $client->setApplicationName($clientCreateData->getApplicationName());
        $client->setRedirectUris([$clientCreateData->getRedirectUris()]);
        $client->setAllowedGrantTypes($clientCreateData->getAllowedGrantTypes());
        $client->setUser($clientCreateData->getUser());

        return $client;
    }
}
