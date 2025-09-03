<?php
// src/Repository/AuthCodeRepository.php

namespace App\Repository;

use App\Security\AuthCode;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;

class AuthCodeRepository implements AuthCodeRepositoryInterface
{
    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return new AuthCode();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
    }

    public function revokeAuthCode($codeId): void
    {
    }

    public function isAuthCodeRevoked($codeId): bool
    {
        return false;
    }
}
