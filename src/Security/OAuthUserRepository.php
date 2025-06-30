<?php

namespace App\Security;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

class OAuthUserRepository implements UserRepositoryInterface
{
    private DocumentManager $documentManager;
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(DocumentManager $documentManager, UserPasswordHasherInterface $passwordHasher) {
        $this->documentManager = $documentManager;
        $this->passwordHasher = $passwordHasher;
    }


    public function getUserEntityByUserCredentials($username, $password, $grantType, $clientEntity): ?UserEntityInterface
    {
        $user = $this->documentManager->getRepository(User::class)->findOneBy(['username' => $username]);

        if (!$user || !$user->isEnabled() || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return null;
        }

        return new $user;
    }
}
