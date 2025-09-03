<?php

namespace App\Repository;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use Exception;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserRepository extends DocumentRepository implements UserProviderInterface
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(User::class));
    }

    public function getAll(): array
    {
        return $this->findAll();
    }

    /**
     * Return user by confirmation token.
     *
     * @param string $token
     * @return User|null
     */
    public function findByConfirmationToken(string $token): ?User
    {
        return $this->createQueryBuilder()
            ->field('confirmationToken')->equals($token)
            ->getQuery()
            ->getSingleResult();
    }

    /**
     * Return the first admin user.
     *
     * @return User|null
     */
    public function getAdmin(): ?User
    {
        return $this->createQueryBuilder()
            ->field('roles')->equals('ROLE_ADMIN')
            ->getQuery()
            ->getSingleResult();
    }

    /**
     * Return the number of users.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->createQueryBuilder()
            ->count()
            ->getQuery()
            ->execute();
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->findOneBy(['username' => $identifier]);

        if (!$user) {
            throw new Exception(sprintf('User "%s" not found.', $identifier));
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new Exception(sprintf('Instances of "%s" are not supported.', get_class($user)));
        }

        $reloadedUser = $this->find($user->getId());
        if (!$reloadedUser) {
            throw new Exception(sprintf('User "%s" could not be reloaded.', $user->getUserIdentifier()));
        }

        return $reloadedUser;
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class;
    }
}
