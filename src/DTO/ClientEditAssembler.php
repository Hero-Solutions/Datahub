<?php

namespace App\DTO;

use App\Document\Client;

class ClientEditAssembler
{
    public function createDTO(Client $client): ClientEditData
    {
        $clientEditData = new ClientEditData();

        $clientEditData->setApplicationName($client->getApplicationName());
        $redirectUris = $client->getRedirectUris();
        $redirectUris = array_shift($redirectUris);
        $clientEditData->setRedirectUris($redirectUris);
        $clientEditData->setAllowedGrantTypes($client->getAllowedGrantTypes());
        $clientEditData->setUser($client->getUser());

        return $clientEditData;
    }

    public function updateEntity(Client $client, ClientEditData $clientEditData): Client
    {
        $client->setApplicationName($clientEditData->getApplicationName());
        $client->setRedirectUris([$clientEditData->getRedirectUris()]);
        $client->setAllowedGrantTypes($clientEditData->getAllowedGrantTypes());
        $client->setUser($clientEditData->getUser());

        return $client;
    }
}
