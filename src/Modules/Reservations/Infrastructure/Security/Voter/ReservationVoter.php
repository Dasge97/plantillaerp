<?php

namespace App\Modules\Reservations\Infrastructure\Security\Voter;

use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Reservations\Domain\Entity\Reservation;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ReservationVoter extends Voter
{
    public const VIEW = 'RESERVATION_VIEW';
    public const EDIT = 'RESERVATION_EDIT';
    public const CANCEL = 'RESERVATION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::CANCEL], true)
            && $subject instanceof Reservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $reservation = $subject;
        if ((string) $reservation->getCompany()->getId() !== (string) $user->getCompany()->getId()) {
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
            self::VIEW => (string) $reservation->getEmployee()->getId() === (string) $employee->getId(),
            self::EDIT, self::CANCEL => false,
            default => false,
        };
    }
}
