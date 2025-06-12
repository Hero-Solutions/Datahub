<?php

namespace App\Security;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;

class OAuthUserRepository implements UserRepositoryInterface
{
    private DocumentManager $documentManager;

    public function __construct(DocumentManager $documentManager) {
        $this->documentManager = $documentManager;
    }

    public function getUserEntityByUserCredentials($username, $password, $grantType, $clientEntity): ?UserEntityInterface
    {
        $user = $this->documentManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user || !password_verify($password, $user->getPassword())) {
            return null;
        }

        return new UserEntity($user->getUsername());
    }
}
