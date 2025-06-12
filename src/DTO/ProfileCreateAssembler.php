<?php

namespace App\DTO;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProfileCreateAssembler
{
    private UserPasswordHasherInterface $passwordHasher;
    private DocumentManager $dm;

    public function __construct(UserPasswordHasherInterface $passwordHasher, DocumentManager $dm)
    {
        $this->passwordHasher = $passwordHasher;
        $this->dm = $dm;
    }

    public function createDTO(User $user): ProfileCreateData
    {
        $repository = $this->dm->getRepository(User::class);
        $profileCreateData = new ProfileCreateData($repository);

        $profileCreateData->setUsername($user->getUsername());
        $profileCreateData->setEmail($user->getEmail());
        $profileCreateData->setFirstName($user->getFirstName());
        $profileCreateData->setLastName($user->getLastName());
        $profileCreateData->setEnabled($user->isEnabled());
        $profileCreateData->setConfirmationToken($user->getConfirmationToken());
        $profileCreateData->setRoles($user->getRoles());

        return $profileCreateData;
    }

    public function updateProfile(User $user, ProfileCreateData $profileCreateData): User
    {
        $user->setUsername($profileCreateData->getUsername());
        $user->setEmail($profileCreateData->getEmail());
        $user->setFirstName($profileCreateData->getFirstName());
        $user->setLastName($profileCreateData->getLastName());
        $user->setEnabled($profileCreateData->getEnabled());
        $user->setConfirmationToken($profileCreateData->getConfirmationToken());
        $user->setRoles($profileCreateData->getRoles());

        if ($profileCreateData->getPlainPassword()) {
            $encoded = $this->passwordHasher->hashPassword(
                $user,
                $profileCreateData->getPlainPassword()
            );

            $user->setPassword($encoded);
        }

        return $user;
    }
}
