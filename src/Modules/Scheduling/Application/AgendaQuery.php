<?php

namespace App\Modules\Scheduling\Application;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Scheduling\Domain\Entity\AgendaBlock;
use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use DateTimeImmutable;

final class AgendaQuery
{
    public function __construct(private readonly AgendaBlockRepository $agendaBlockRepository)
    {
    }

    /** @return list<AgendaBlock> */
    public function findForRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $employeeId = null): array
    {
        return $this->agendaBlockRepository->findForRange($company, $startDateTime, $endDateTime, $employeeId);
    }
}
