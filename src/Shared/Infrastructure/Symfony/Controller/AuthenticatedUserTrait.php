<?php

namespace App\Shared\Infrastructure\Symfony\Controller;

use App\Core\User\Domain\Entity\User;
use LogicException;

trait AuthenticatedUserTrait
{
    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new LogicException('Authenticated user is required.');
        }

        return $user;
    }
}
