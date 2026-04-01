<?php

namespace App\Modules\Scheduling\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Scheduling\Application\AgendaBuilder;
use App\Modules\Scheduling\Application\AgendaQuery;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/agenda-blocks')]
final class AdminAgendaBlockController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_admin_agenda_blocks', methods: ['GET'])]
    public function index(Request $request, AgendaQuery $agendaQuery, EmployeeRepository $employeeRepository): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();

        $from = $this->parseDate((string) $request->query->get('from'), 'today 00:00:00');
        $to = $this->parseDate((string) $request->query->get('to'), 'today 23:59:59');
        $employeeId = (string) $request->query->get('employee', '');

        $blocks = $agendaQuery->findForRange($company, $from, $to, '' !== $employeeId ? $employeeId : null);

        return $this->render('admin/agenda_blocks/index.html.twig', [
            'blocks' => $blocks,
            'employees' => $employeeRepository->findByCompany($company),
            'filters' => [
                'from' => $from,
                'to' => $to,
                'employee' => $employeeId,
            ],
        ]);
    }

    #[Route('/rebuild', name: 'app_admin_agenda_blocks_rebuild', methods: ['POST'])]
    public function rebuild(Request $request, AgendaBuilder $agendaBuilder): RedirectResponse
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        if (!$this->isCsrfTokenValid('agenda_blocks_rebuild', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF no valido.');

            return $this->redirectToRoute('app_admin_agenda_blocks');
        }

        $company = $this->getAuthenticatedUser()->getCompany();
        $from = $this->parseDate((string) $request->request->get('from'), 'today 00:00:00');
        $to = $this->parseDate((string) $request->request->get('to'), 'today 23:59:59');
        $employeeId = (string) $request->request->get('employee', '');

        $agendaBuilder->rebuildRange($company, $from, $to, '' !== $employeeId ? [$employeeId] : []);
        $this->addFlash('success', sprintf('Agenda recalculada de %s a %s', $from->format('Y-m-d H:i'), $to->format('Y-m-d H:i')));

        return $this->redirectToRoute('app_admin_agenda_blocks', [
            'from' => $from->format('Y-m-d H:i'),
            'to' => $to->format('Y-m-d H:i'),
            'employee' => $employeeId,
        ]);
    }

    private function parseDate(string $value, string $fallback): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable('' === $value ? $fallback : $value);
        } catch (\Throwable) {
            return new DateTimeImmutable($fallback);
        }
    }
}
