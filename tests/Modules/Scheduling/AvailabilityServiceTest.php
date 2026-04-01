<?php

namespace App\Tests\Modules\Scheduling;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Entity\User;
use App\Modules\Scheduling\Application\AvailabilityService;
use App\Modules\Scheduling\Domain\Entity\AgendaBlock;
use App\Modules\Scheduling\Domain\Enum\AgendaBlockStatus;
use App\Modules\Scheduling\Domain\Enum\AgendaBlockType;
use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;

final class AvailabilityServiceTest extends TestCase
{
    public function testIsAvailableWhenNoBlocks(): void
    {
        $company = new Company('Acme', 'acme');
        $user = new User($company, 'pro@example.com', []);
        $employee = new Employee($company, $user, 'Pro Employee');

        $repo = $this->createMock(AgendaBlockRepository::class);
        $repo->method('findOverlappingBusyOrBlocked')->willReturn([]);

        $service = new AvailabilityService($repo);

        $start = new DateTimeImmutable('2024-01-02 10:00:00');
        $end = new DateTimeImmutable('2024-01-02 11:00:00');

        self::assertTrue($service->isAvailable($employee, $start, $end));
    }

    public function testAssertAvailableThrowsWhenBlocked(): void
    {
        $company = new Company('Acme', 'acme');
        $user = new User($company, 'pro@example.com', []);
        $employee = new Employee($company, $user, 'Pro Employee');

        $block = new AgendaBlock(
            $company,
            $employee,
            AgendaBlockType::MANUAL_BLOCK,
            AgendaBlockStatus::BLOCKED,
            new DateTimeImmutable('2024-01-02 10:00:00'),
            new DateTimeImmutable('2024-01-02 11:00:00'),
        );

        $repo = $this->createMock(AgendaBlockRepository::class);
        $repo->method('findOverlappingBusyOrBlocked')->willReturn([$block]);

        $service = new AvailabilityService($repo);

        $this->expectException(LogicException::class);
        $service->assertAvailable(
            $employee,
            new DateTimeImmutable('2024-01-02 10:30:00'),
            new DateTimeImmutable('2024-01-02 11:00:00'),
        );
    }
}
