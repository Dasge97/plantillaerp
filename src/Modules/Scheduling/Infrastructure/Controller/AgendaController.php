<?php

namespace App\Modules\Scheduling\Infrastructure\Controller;

use App\Core\Company\Infrastructure\Persistence\Doctrine\CompanyRepository;
use App\Modules\Scheduling\Application\AgendaQuery;
use App\Core\User\Domain\Entity\User;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/agenda')]
final class AgendaController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('/blocks', name: 'app_agenda_blocks', methods: ['GET'])]
    public function blocks(Request $request, AgendaQuery $agendaQuery, CompanyRepository $companyRepository): JsonResponse
    {
        $securityUser = $this->getUser();
        $company = $securityUser instanceof User ? $securityUser->getCompany() : $companyRepository->findDefaultCompany();
        if (null === $company) {
            return new JsonResponse(['error' => 'No hay empresa configurada.'], 404);
        }

        $from = $this->parseDate((string) $request->query->get('from'), 'today 00:00:00');
        $to = $this->parseDate((string) $request->query->get('to'), 'today 23:59:59');
        $employeeId = (string) $request->query->get('employee');

        $blocks = $agendaQuery->findForRange($company, $from, $to, $employeeId !== '' ? $employeeId : null);

        $data = array_map(static function ($block): array {
            return [
                'id' => (string) $block->getId(),
                'employee_id' => (string) $block->getEmployee()->getId(),
                'type' => $block->getType()->value,
                'status' => $block->getStatus()->value,
                'source_id' => null !== $block->getSourceId() ? (string) $block->getSourceId() : null,
                'start' => $block->getStartDateTime()->format(DateTimeImmutable::ATOM),
                'end' => $block->getEndDateTime()->format(DateTimeImmutable::ATOM),
            ];
        }, $blocks);

        return new JsonResponse(['data' => $data]);
    }

    private function parseDate(string $value, string $fallback): DateTimeImmutable
    {
        if ('' === $value) {
            return new DateTimeImmutable($fallback);
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable) {
            return new DateTimeImmutable($fallback);
        }
    }
}
