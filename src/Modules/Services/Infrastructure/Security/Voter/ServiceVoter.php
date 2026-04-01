<?php

namespace App\Modules\Services\Infrastructure\Security\Voter;

use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Services\Domain\Entity\Service;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ServiceVoter extends Voter
{
    public const VIEW = 'SERVICE_VIEW';
    public const EDIT = 'SERVICE_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true)
            && $subject instanceof Service;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $service = $subject;
        if ((string) $service->getCompany()->getId() !== (string) $user->getCompany()->getId()) {
            return false;
        }

        if (in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            return true;
        }

        $employee = $user->getEmployee();
        if (null === $employee) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => $employee->canPerform($service),
            self::EDIT => false,
            default => false,
        };
    }
}
