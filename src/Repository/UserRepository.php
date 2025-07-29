<?php

namespace App\Repository;

use Doctrine\ODM\MongoDB\DocumentManager;
use App\Document\User;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Repositories\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserRepository extends DocumentRepository implements UserRepositoryInterface, UserProviderInterface
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(DocumentManager $documentManager, UserPasswordHasherInterface $passwordHasher) {
        $this->passwordHasher = $passwordHasher;
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(User::class));
    }

    public function getUserEntityByUserCredentials($username, $password, $grantType, $clientEntity): ?UserEntityInterface
    {
        /** @var User $user **/
        $user = $this->findOneBy(['username' => $username]);

        if (!$user || !$user->isEnabled() || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return null;
        }

        return $user;
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        /** @var User $user **/
        $user = $this->findOneBy(['username' => $identifier]);

        if (!$user) {
            throw new UserNotFoundException(sprintf('User "%s" not found.', $identifier));
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class;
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
