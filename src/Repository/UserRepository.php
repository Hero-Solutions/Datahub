<?php

namespace App\Repository;

use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use App\Document\User;

class UserRepository extends DocumentRepository
{
    /**
     * Return all stored users.
     *
     * @return iterable<User>
     */
    public function getAll(): iterable
    {
        return $this->createQueryBuilder()
            ->getQuery()
            ->execute();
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
