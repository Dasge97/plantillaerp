<?php

namespace App\Core\Security\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Core\User\Infrastructure\Persistence\Doctrine\UserRepository;
use App\Modules\Clients\Infrastructure\Persistence\Doctrine\ClientRepository;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function __invoke(
        ReservationRepository $reservationRepository,
        ServiceRepository $serviceRepository,
        ClientRepository $clientRepository,
        EmployeeRepository $employeeRepository,
        UserRepository $userRepository,
    ): Response {
        if (!$this->getUser()) {
            return new RedirectResponse($this->generateUrl('app_reservations_agenda'));
        }

        $user = $this->getAuthenticatedUser();
        $isAdmin = in_array(UserRole::ADMIN->value, $user->getRoles(), true);

        return $this->render('dashboard/index.html.twig', [
            'currentUser' => $user,
            'isAdmin' => $isAdmin,
            'stats' => [
                'reservations' => $reservationRepository->countVisibleForUser($user),
                'services' => $serviceRepository->countVisibleForUser($user),
                'clients' => $isAdmin ? $clientRepository->countByCompany($user->getCompany()) : null,
                'employees' => $isAdmin ? $employeeRepository->countByCompany($user->getCompany()) : null,
                'users' => $isAdmin ? $userRepository->countByCompany($user->getCompany()) : null,
            ],
        ]);
    }
}
