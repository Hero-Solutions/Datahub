<?php

namespace App\Repository;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

class UserRepository extends DocumentRepository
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
}
