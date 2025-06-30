<?php

namespace App\DTO;

use App\Document\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProfileEditAssembler
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function createDTO(User $user): ProfileEditData
    {
        $dto = new ProfileEditData();
        $dto->setUsername($user->getUsername());
        $dto->setEmail($user->getEmail());
        $dto->setFirstName($user->getFirstName());
        $dto->setLastName($user->getLastName());
        $dto->setEnabled($user->isEnabled());
        $dto->setConfirmationToken($user->getConfirmationToken());
        $dto->setRoles($user->getRoles());

        return $dto;
    }

    public function updateProfile(User $user, ProfileEditData $dto): User
    {
        $user->setUsername($dto->getUsername());
        $user->setEmail($dto->getEmail());
        $user->setFirstName($dto->getFirstName());
        $user->setLastName($dto->getLastName());
        $user->setEnabled($dto->isEnabled());
        $user->setConfirmationToken($dto->getConfirmationToken());

        $roles = $dto->getRoles();

        if (!in_array('ROLE_ADMIN', $roles) && in_array('ROLE_ADMIN', $user->getRoles())) {
            $roles[] = 'ROLE_ADMIN';
        }

        $user->setRoles($roles);

        if ($dto->getPlainPassword()) {
            $encoded = $this->passwordHasher->hashPassword($user, $dto->getPlainPassword());
            $user->setPassword($encoded);
        }

        return $user;
    }
}
