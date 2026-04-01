<?php

namespace App\Modules\Reservations\Infrastructure\Controller;

use App\Core\Company\Domain\Entity\Company;
use App\Core\Company\Infrastructure\Persistence\Doctrine\CompanyRepository;
use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Clients\Infrastructure\Persistence\Doctrine\ClientRepository;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Notifications\Application\NotificationService;
use App\Modules\Scheduling\Application\AgendaBuilder;
use App\Modules\Scheduling\Application\AvailabilityService;
use App\Modules\Scheduling\Application\AgendaQuery;
use App\Modules\Reservations\Infrastructure\Form\PublicReservationRequestFormData;
use App\Modules\Reservations\Infrastructure\Form\PublicReservationRequestType;
use App\Modules\Reservations\Infrastructure\Form\ReservationFormData;
use App\Modules\Reservations\Infrastructure\Form\ReservationType;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Modules\Reservations\Infrastructure\Security\Voter\ReservationVoter;
use App\Modules\Scheduling\Domain\Entity\AgendaBlock;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/reservations')]
final class ReservationController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('/agenda', name: 'app_reservations_agenda', methods: ['GET', 'POST'])]
    public function agenda(Request $request, ReservationRepository $reservationRepository, EmployeeRepository $employeeRepository, EmployeeTimeBlockRepository $timeBlockRepository, ClientRepository $clientRepository, ServiceRepository $serviceRepository, EntityManagerInterface $entityManager, CompanyRepository $companyRepository, AgendaQuery $agendaQuery, AvailabilityService $availabilityService, AgendaBuilder $agendaBuilder): Response
    {
        $securityUser = $this->getUser();
        $user = $securityUser instanceof User ? $securityUser : null;
        $company = $user?->getCompany() ?? $companyRepository->findDefaultCompany();
        if (!$company instanceof Company) {
            throw $this->createNotFoundException('No hay una configuracion de negocio disponible.');
        }

        $isAdmin = $user instanceof User && in_array(UserRole::ADMIN->value, $user->getRoles(), true);
        $isPublicAgenda = !($user instanceof User);
        $date = new DateTimeImmutable(($request->query->get('date') ?: 'today') . ' 00:00:00');
        $employeeId = (string) $request->query->get('employee', '');
        $view = (string) $request->query->get('view', 'month');
        if (!in_array($view, ['month', 'week', 'day'], true)) {
            $view = 'month';
        }
        $employees = $user instanceof User
            ? $employeeRepository->findVisibleForUser($user)
            : array_values(array_filter($employeeRepository->findByCompany($company), static fn (Employee $employee): bool => $employee->isActive()));
        $services = array_values(array_filter($serviceRepository->findByCompany($company), static fn ($service) => $service->isActive()));

        $quickReservationData = new PublicReservationRequestFormData();
        $this->prefillPublicReservationData($quickReservationData, $request, $employees);
        $quickReservationForm = $this->createForm(PublicReservationRequestType::class, $quickReservationData, [
            'services' => $services,
            'employees' => $employees,
        ]);
        $quickReservationForm->handleRequest($request);

        if ($quickReservationForm->isSubmitted() && $quickReservationForm->isValid()) {
            $creationResult = $this->handlePublicReservationSubmission($quickReservationData, $company, $clientRepository, $reservationRepository, $timeBlockRepository, $entityManager, $availabilityService, $agendaBuilder);
            if ($creationResult instanceof Reservation) {
                $this->addFlash('success', 'Tu cita se ha registrado correctamente.');

                return $this->redirectToRoute('app_reservations_agenda', [
                    'view' => (string) $request->request->get('_agenda_view', $view),
                    'date' => (string) $request->request->get('_agenda_date', $date->format('Y-m-d')),
                    'employee' => (string) $request->request->get('_agenda_employee', $employeeId),
                    'reservation' => $isAdmin ? (string) $creationResult->getId() : '',
                ]);
            }
        }

        $dayReservations = $user instanceof User
            ? $reservationRepository->findAgendaForUser($user, $date, $employeeId !== '' ? $employeeId : null)
            : $reservationRepository->findAgendaForCompany($company, $date, $employeeId !== '' ? $employeeId : null);
        $dayTimeBlocks = $timeBlockRepository->findForDay($company, $date, $employeeId !== '' ? $employeeId : null);
        $dayAgendaBlocks = $agendaQuery->findForRange($company, $date->setTime(0, 0), $date->setTime(23, 59, 59), $employeeId !== '' ? $employeeId : null);
        $selectedReservation = $user instanceof User ? $this->resolveSelectedReservation($request, $reservationRepository, $user->getRoles()) : null;
        $agendaBoards = $this->buildAgendaBoards($date, $employees, $dayAgendaBlocks, $dayReservations, $dayTimeBlocks, $company->getBookingIntervalMinutes());
        $weekStart = $date->modify('monday this week');
        $weekEnd = $weekStart->modify('+6 days')->setTime(23, 59, 59);
        $weekReservations = $user instanceof User
            ? $reservationRepository->findForRange($user, $weekStart, $weekEnd, $employeeId !== '' ? $employeeId : null)
            : $reservationRepository->findForCompanyRange($company, $weekStart, $weekEnd, $employeeId !== '' ? $employeeId : null);
        $weekTimeBlocks = $timeBlockRepository->findForRange($company, $weekStart, $weekEnd, $employeeId !== '' ? $employeeId : null);
        $weekAgendaBlocks = $agendaQuery->findForRange($company, $weekStart, $weekEnd, $employeeId !== '' ? $employeeId : null);
        $monthStart = $date->modify('first day of this month')->modify('monday this week');
        $monthEnd = $date->modify('last day of this month')->modify('sunday this week')->setTime(23, 59, 59);
        $monthGrid = $this->buildMonthGrid(
            $date,
            $user instanceof User
                ? $reservationRepository->findForRange($user, $monthStart, $monthEnd, $employeeId !== '' ? $employeeId : null)
                : $reservationRepository->findForCompanyRange($company, $monthStart, $monthEnd, $employeeId !== '' ? $employeeId : null),
            $timeBlockRepository->findForRange($company, $monthStart, $monthEnd, $employeeId !== '' ? $employeeId : null),
            $agendaQuery->findForRange($company, $monthStart, $monthEnd, $employeeId !== '' ? $employeeId : null),
        );

        return $this->render('reservations/agenda.html.twig', [
            'date' => $date,
            'view' => $view,
            'intervalMinutes' => $company->getBookingIntervalMinutes(),
            'employees' => $employees,
            'isPublicAgenda' => $isPublicAgenda,
            'selectedEmployeeId' => $employeeId,
            'isAdmin' => $isAdmin,
             'agendaBoards' => $agendaBoards,
             'dailyTimeLabels' => $this->collectDailyTimeLabels($agendaBoards),
             'scheduleTimeLabels' => $this->buildScheduleTimeLabels($employees, $company->getBookingIntervalMinutes()),
             'selectedReservation' => $selectedReservation,
             'weekStart' => $weekStart,
             'weekDays' => $this->buildWeekDays($weekStart),
             'weeklyBoards' => $this->buildWeeklyBoards($employees, $weekReservations, $weekTimeBlocks, $weekAgendaBlocks, $weekStart),
             'monthGrid' => $monthGrid,
             'quickReservationForm' => $quickReservationForm?->createView(),
         ]);
    }

    #[Route('/agenda/weekly', name: 'app_reservations_agenda_weekly', methods: ['GET'])]
    public function weeklyAgenda(Request $request): RedirectResponse
    {
        return $this->redirectToRoute('app_reservations_agenda', [
            'view' => 'week',
            'date' => (string) $request->query->get('date', (new DateTimeImmutable('today'))->format('Y-m-d')),
            'employee' => (string) $request->query->get('employee', ''),
            'reservation' => (string) $request->query->get('reservation', ''),
        ]);
    }

    #[Route('', name: 'app_reservations_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $reservationRepository, EmployeeRepository $employeeRepository): Response
    {
        $user = $this->getAuthenticatedUser();
        $filters = [
            'status' => $request->query->get('status'),
            'employee' => $request->query->get('employee'),
            'code' => $request->query->get('code'),
            'date' => $request->query->get('date'),
        ];

        return $this->render('reservations/index.html.twig', [
            'reservations' => $reservationRepository->findVisibleForUser($user, array_filter($filters)),
            'filters' => $filters,
            'isAdmin' => in_array(UserRole::ADMIN->value, $user->getRoles(), true),
            'employees' => $employeeRepository->findByCompany($user->getCompany()),
        ]);
    }

    #[Route('/new', name: 'app_reservations_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        ClientRepository $clientRepository,
        ServiceRepository $serviceRepository,
        EmployeeRepository $employeeRepository,
        ReservationRepository $reservationRepository,
        EntityManagerInterface $entityManager,
        AvailabilityService $availabilityService,
        AgendaBuilder $agendaBuilder,
        NotificationService $notificationService,
    ): Response {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $user = $this->getAuthenticatedUser();
        $data = new ReservationFormData();
        $this->prefillReservationFormData($data, $request, $employeeRepository, $user->getCompany());
        $form = $this->createForm(ReservationType::class, $data, [
            'clients' => $clientRepository->findByCompany($user->getCompany()),
            'services' => $serviceRepository->findByCompany($user->getCompany()),
            'employees' => $employeeRepository->findByCompany($user->getCompany()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                 $endDateTime = $data->startDateTime->add(new DateInterval(sprintf('PT%dM', $data->service->getDurationMinutes())));
                 $availabilityService->assertAvailable($data->employee, $data->startDateTime, $endDateTime);

                 $reservation = new Reservation($user->getCompany(), $data->client, $data->service, $data->employee, $data->startDateTime);
                 match ($data->status) {
                     ReservationStatus::CONFIRMED => $reservation->confirm(),
                     ReservationStatus::CANCELLED => $reservation->cancel(),
                     default => $reservation->markPending(),
                 };
                 $reservation->changeInternalNotes($data->internalNotes);

                 $entityManager->persist($reservation);
                 $entityManager->flush();
                 if ($reservation->getStatus() === ReservationStatus::CONFIRMED) {
                     $notificationService->sendConfirmation($reservation);
                 } elseif ($reservation->getStatus() === ReservationStatus::CANCELLED) {
                     $notificationService->sendCancellation($reservation);
                 }
                 $agendaBuilder->rebuildRange(
                     $user->getCompany(),
                     $data->startDateTime->setTime(0, 0),
                     $data->startDateTime->setTime(23, 59, 59),
                     [(string) $data->employee->getId()],
                 );
                 $this->addFlash('success', 'Reserva creada correctamente.');

                 return $this->redirectToRoute('app_reservations_index');
            } catch (LogicException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('reservations/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nueva reserva',
        ]);
    }

    #[Route('/lookup', name: 'app_reservations_lookup', methods: ['GET'])]
    public function lookup(Request $request, ReservationRepository $reservationRepository): Response
    {
        $code = strtoupper(trim((string) $request->query->get('code')));
        $reservation = $code !== '' ? $reservationRepository->findOneByCode($code) : null;

        return $this->render('reservations/lookup.html.twig', [
            'reservation' => $reservation,
            'code' => $code,
        ]);
    }

    #[Route('/{id}', name: 'app_reservations_show', methods: ['GET'])]
    public function show(string $id, ReservationRepository $reservationRepository): Response
    {
        $reservation = $this->findReservation($reservationRepository, $id);
        $this->denyAccessUnlessGranted(ReservationVoter::VIEW, $reservation);

        return $this->render('reservations/show.html.twig', [
            'reservation' => $reservation,
            'isAdmin' => in_array(UserRole::ADMIN->value, $this->getAuthenticatedUser()->getRoles(), true),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservations_edit', methods: ['GET', 'POST'])]
    public function edit(
        string $id,
        Request $request,
        ReservationRepository $reservationRepository,
        ClientRepository $clientRepository,
        ServiceRepository $serviceRepository,
        EmployeeRepository $employeeRepository,
        EntityManagerInterface $entityManager,
        AvailabilityService $availabilityService,
        AgendaBuilder $agendaBuilder,
        NotificationService $notificationService,
    ): Response {
        $reservation = $this->findReservation($reservationRepository, $id);
        $this->denyAccessUnlessGranted(ReservationVoter::EDIT, $reservation);
        $data = ReservationFormData::fromEntity($reservation);
        $company = $this->getAuthenticatedUser()->getCompany();
        $form = $this->createForm(ReservationType::class, $data, [
            'clients' => $clientRepository->findByCompany($company),
            'services' => $serviceRepository->findByCompany($company),
            'employees' => $employeeRepository->findByCompany($company),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                 $endDateTime = $data->startDateTime->add(new DateInterval(sprintf('PT%dM', $data->service->getDurationMinutes())));
                 $availabilityService->assertAvailable($data->employee, $data->startDateTime, $endDateTime);

                 $reservation->reschedule($data->client, $data->service, $data->employee, $data->startDateTime);
                 match ($data->status) {
                     ReservationStatus::CONFIRMED => $reservation->confirm(),
                     ReservationStatus::CANCELLED => $reservation->cancel(),
                     default => $reservation->markPending(),
                 };
                 $reservation->changeInternalNotes($data->internalNotes);

                 $entityManager->flush();
                 if ($reservation->getStatus() === ReservationStatus::CONFIRMED) {
                     $notificationService->sendConfirmation($reservation);
                 } elseif ($reservation->getStatus() === ReservationStatus::CANCELLED) {
                     $notificationService->sendCancellation($reservation);
                 }
                 $agendaBuilder->rebuildRange(
                     $reservation->getCompany(),
                     $reservation->getStartDateTime()->setTime(0, 0),
                     $reservation->getEndDateTime()->setTime(23, 59, 59),
                     [(string) $reservation->getEmployee()->getId()],
                 );
                 $this->addFlash('success', 'Reserva actualizada.');

                 return $this->redirectToRoute('app_reservations_show', ['id' => (string) $reservation->getId()]);
            } catch (LogicException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('reservations/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar reserva',
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_reservations_cancel', methods: ['POST'])]
    public function cancel(string $id, Request $request, ReservationRepository $reservationRepository, EntityManagerInterface $entityManager, AgendaBuilder $agendaBuilder): Response
    {
        $reservation = $this->findReservation($reservationRepository, $id);
        $this->denyAccessUnlessGranted(ReservationVoter::CANCEL, $reservation);

        if (!$this->isCsrfTokenValid('cancel_reservation_' . (string) $reservation->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'No se ha podido validar la cancelacion de la reserva.');

            return $this->redirectToRoute('app_reservations_show', ['id' => (string) $reservation->getId()]);
        }

        $reservation->cancel();
        $entityManager->flush();
        $agendaBuilder->rebuildRange(
            $reservation->getCompany(),
            $reservation->getStartDateTime()->setTime(0, 0),
            $reservation->getEndDateTime()->setTime(23, 59, 59),
            [(string) $reservation->getEmployee()->getId()],
        );
        $this->addFlash('success', 'Reserva cancelada.');

        return $this->redirectToRoute('app_reservations_show', ['id' => (string) $reservation->getId()]);
    }

    private function findReservation(ReservationRepository $reservationRepository, string $id): Reservation
    {
        $reservation = $reservationRepository->find(Uuid::fromString($id));
        if (!$reservation instanceof Reservation) {
            throw $this->createNotFoundException('Reserva no encontrada.');
        }

        return $reservation;
    }

    /** @param list<Employee> $employees
     *  @param list<\App\Modules\Scheduling\Domain\Entity\AgendaBlock> $agendaBlocks
     *  @param list<Reservation> $reservations
     *  @param list<EmployeeTimeBlock> $timeBlocks
     *  @return array<int, array{employee: Employee, isWorkingDay: bool, totalRows: int, slots: array<int, array{time: string, status: string}>, events: array<int, array{kind: string, blockId: string, rowStart: int, rowSpan: int, reservation: ?Reservation, timeBlock: ?EmployeeTimeBlock}>}>
     */
    private function buildAgendaBoards(DateTimeImmutable $date, array $employees, array $agendaBlocks, array $reservations, array $timeBlocks, int $intervalMinutes): array
    {
        $reservationMap = [];
        foreach ($reservations as $reservation) {
            $reservationMap[(string) $reservation->getId()] = $reservation;
        }

        $timeBlockMap = [];
        foreach ($timeBlocks as $timeBlock) {
            $timeBlockMap[(string) $timeBlock->getId()] = $timeBlock;
        }

        $boards = [];

        foreach ($employees as $employee) {
            $employeeBlocks = array_values(array_filter(
                $agendaBlocks,
                static fn ($block): bool => (string) $block->getEmployee()->getId() === (string) $employee->getId(),
            ));

            $slots = [];
            $events = [];
            $isWorkingDay = $employee->worksOnWeekday((int) $date->format('N')) && !$this->isWeekendClosed($date);

            if ($isWorkingDay) {
                $cursor = $date->setTime((int) $employee->getWorkdayStartTime()->format('H'), (int) $employee->getWorkdayStartTime()->format('i'));
                $end = $date->setTime((int) $employee->getWorkdayEndTime()->format('H'), (int) $employee->getWorkdayEndTime()->format('i'));
                $rowIndex = 1;

                while ($cursor < $end) {
                    $slotEnd = $cursor->add(new DateInterval(sprintf('PT%dM', $intervalMinutes)));
                    $blockInSlot = $this->pickBlockForSlot($employeeBlocks, $cursor, $slotEnd);

                    $status = 'available';
                    $eventKind = null;
                    $eventReservation = null;
                    $eventTimeBlock = null;

                    if (null !== $blockInSlot) {
                        if ($blockInSlot->getType()->value === 'reservation') {
                            $status = 'occupied';
                            $eventKind = 'reservation';
                            $eventReservation = null !== $blockInSlot->getSourceId() ? ($reservationMap[(string) $blockInSlot->getSourceId()] ?? null) : null;
                        } elseif ($blockInSlot->getType()->value === 'manual_block') {
                            $status = 'blocked';
                            $eventKind = 'timeBlock';
                            $eventTimeBlock = null !== $blockInSlot->getSourceId() ? ($timeBlockMap[(string) $blockInSlot->getSourceId()] ?? null) : null;
                        }
                    }

                    $slots[] = [
                        'time' => $cursor->format('H:i'),
                        'status' => $status,
                    ];

                    if (null !== $blockInSlot && null !== $eventKind && !$this->eventAlreadyRegistered($events, $eventKind, (string) $blockInSlot->getId())) {
                        $events[] = [
                            'kind' => $eventKind,
                            'blockId' => (string) $blockInSlot->getId(),
                            'rowStart' => $rowIndex,
                            'rowSpan' => max(1, (int) ceil(($this->minutesBetween($blockInSlot->getStartDateTime(), $blockInSlot->getEndDateTime())) / $intervalMinutes)),
                            'reservation' => $eventReservation,
                            'timeBlock' => $eventTimeBlock,
                        ];
                    }

                    $cursor = $slotEnd;
                    ++$rowIndex;
                }
            }

            $boards[] = [
                'employee' => $employee,
                'isWorkingDay' => $isWorkingDay,
                'totalRows' => count($slots),
                'slots' => $slots,
                'events' => $events,
            ];
        }

        return $boards;
    }

    /** @return list<DateTimeImmutable> */
    private function buildWeekDays(DateTimeImmutable $weekStart): array
    {
        $days = [];
        for ($offset = 0; $offset < 7; ++$offset) {
            $days[] = $weekStart->modify(sprintf('+%d days', $offset));
        }

        return $days;
    }

    /** @param list<Employee> $employees
     *  @param list<Reservation> $reservations
     *  @param list<EmployeeTimeBlock> $timeBlocks
     *  @param list<AgendaBlock> $agendaBlocks
     *  @return array<int, array{employee: Employee, days: array<int, array{date: DateTimeImmutable, reservations: array<int, Reservation>, timeBlocks: array<int, EmployeeTimeBlock>, agendaBlocks: array<int, AgendaBlock>, isWorkingDay: bool}>}>
     */
    private function buildWeeklyBoards(array $employees, array $reservations, array $timeBlocks, array $agendaBlocks, DateTimeImmutable $weekStart): array
    {
        $boards = [];

        foreach ($employees as $employee) {
            $days = [];
            foreach ($this->buildWeekDays($weekStart) as $date) {
                $days[] = [
                    'date' => $date,
                    'reservations' => array_values(array_filter(
                        $reservations,
                        static fn (Reservation $reservation): bool => (string) $reservation->getEmployee()->getId() === (string) $employee->getId()
                            && $reservation->getStartDateTime()->format('Y-m-d') === $date->format('Y-m-d'),
                    )),
                    'timeBlocks' => array_values(array_filter(
                        $timeBlocks,
                        static fn (EmployeeTimeBlock $timeBlock): bool => (string) $timeBlock->getEmployee()->getId() === (string) $employee->getId()
                            && $timeBlock->getStartDateTime()->format('Y-m-d') <= $date->format('Y-m-d')
                            && $timeBlock->getEndDateTime()->format('Y-m-d') >= $date->format('Y-m-d'),
                    )),
                    'agendaBlocks' => array_values(array_filter(
                        $agendaBlocks,
                        static fn (AgendaBlock $block): bool => (string) $block->getEmployee()->getId() === (string) $employee->getId()
                            && $block->getStartDateTime()->format('Y-m-d') <= $date->format('Y-m-d')
                            && $block->getEndDateTime()->format('Y-m-d') >= $date->format('Y-m-d'),
                    )),
                    'isWorkingDay' => $employee->worksOnWeekday((int) $date->format('N')) && !$this->isWeekendClosed($date),
                ];
            }

            $boards[] = [
                'employee' => $employee,
                'days' => $days,
            ];
        }

        return $boards;
    }

    /** @param array<int, array{employee: Employee, isWorkingDay: bool, slots: array<int, array{time: string, reservation: ?Reservation, timeBlock: ?EmployeeTimeBlock, status: string}>}> $agendaBoards
     *  @return list<string>
     */
    private function collectDailyTimeLabels(array $agendaBoards): array
    {
        $labels = [];

        foreach ($agendaBoards as $board) {
            foreach ($board['slots'] as $slot) {
                $labels[] = $slot['time'];
            }
        }

        $labels = array_values(array_unique($labels));
        sort($labels);

        return $labels;
    }

    /** @param list<Employee> $employees
     *  @return list<string>
     */
    private function buildScheduleTimeLabels(array $employees, int $intervalMinutes): array
    {
        $startMinutes = 24 * 60;
        $endMinutes = 0;

        foreach ($employees as $employee) {
            $startMinutes = min($startMinutes, ((int) $employee->getWorkdayStartTime()->format('H') * 60) + (int) $employee->getWorkdayStartTime()->format('i'));
            $endMinutes = max($endMinutes, ((int) $employee->getWorkdayEndTime()->format('H') * 60) + (int) $employee->getWorkdayEndTime()->format('i'));
        }

        if (24 * 60 === $startMinutes) {
            $startMinutes = 9 * 60;
            $endMinutes = 18 * 60;
        }

        $labels = [];
        for ($minutes = $startMinutes; $minutes < $endMinutes; $minutes += $intervalMinutes) {
            $labels[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $labels;
    }

    private function minutesBetween(DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): int
    {
        return ((int) $endDateTime->format('H') * 60 + (int) $endDateTime->format('i'))
            - (((int) $startDateTime->format('H') * 60) + (int) $startDateTime->format('i'));
    }

    /** @param array<int, array{kind: string, blockId: string, rowStart: int, rowSpan: int, reservation: ?Reservation, timeBlock: ?EmployeeTimeBlock}> $events */
    private function eventAlreadyRegistered(array $events, string $kind, string $id): bool
    {
        foreach ($events as $event) {
            if ($event['kind'] === $kind && $event['blockId'] === $id) {
                return true;
            }
        }

        return false;
    }

    /** @param list<AgendaBlock> $blocks */
    private function pickBlockForSlot(array $blocks, DateTimeImmutable $slotStart, DateTimeImmutable $slotEnd): ?AgendaBlock
    {
        $candidates = array_values(array_filter(
            $blocks,
            static fn (AgendaBlock $block): bool => $block->overlaps($slotStart, $slotEnd),
        ));

        if ($candidates === []) {
            return null;
        }

        usort($candidates, static function (AgendaBlock $a, AgendaBlock $b): int {
            $priority = [
                'reservation' => 3,
                'manual_block' => 2,
                'shift' => 1,
            ];

            return $priority[$b->getType()->value] <=> $priority[$a->getType()->value];
        });

        return $candidates[0] ?? null;
    }

    private function resolveSelectedReservation(Request $request, ReservationRepository $reservationRepository, array $roles): ?Reservation
    {
        $reservationId = (string) $request->query->get('reservation', '');
        if ('' === $reservationId) {
            return null;
        }

        try {
            $reservation = $reservationRepository->find(Uuid::fromString($reservationId));
        } catch (\Throwable) {
            return null;
        }

        if (!$reservation instanceof Reservation) {
            return null;
        }

        if (!in_array(UserRole::ADMIN->value, $roles, true)) {
            $this->denyAccessUnlessGranted(ReservationVoter::VIEW, $reservation);
        }

        return $reservation;
    }

    private function prefillReservationFormData(ReservationFormData $data, Request $request, EmployeeRepository $employeeRepository, \App\Core\Company\Domain\Entity\Company $company): void
    {
        $startDateTime = (string) $request->query->get('start', '');
        if ('' !== $startDateTime) {
            try {
                $data->startDateTime = new DateTimeImmutable($startDateTime);
            } catch (\Throwable) {
            }
        }

        $employeeId = (string) $request->query->get('employee', '');
        if ('' !== $employeeId) {
            try {
                $employee = $employeeRepository->find(Uuid::fromString($employeeId));
                if ($employee instanceof Employee && (string) $employee->getCompany()->getId() === (string) $company->getId()) {
                    $data->employee = $employee;
                }
            } catch (\Throwable) {
            }
        }
    }

    /** @param list<Reservation> $reservations
     *  @param list<EmployeeTimeBlock> $timeBlocks
     *  @param list<AgendaBlock> $agendaBlocks
     *  @return array<int, array<int, array{date: DateTimeImmutable, isCurrentMonth: bool, isToday: bool, isBookable: bool, reservations: array<int, Reservation>, timeBlocks: array<int, EmployeeTimeBlock>, agendaBlocks: array<int, AgendaBlock>}>>
     */
    private function buildMonthGrid(DateTimeImmutable $date, array $reservations, array $timeBlocks, array $agendaBlocks): array
    {
        $gridStart = $date->modify('first day of this month')->modify('monday this week');
        $weeks = [];

        for ($week = 0; $week < 6; ++$week) {
            $days = [];
            for ($dayOffset = 0; $dayOffset < 7; ++$dayOffset) {
                $currentDate = $gridStart->modify(sprintf('+%d days', ($week * 7) + $dayOffset));
                $days[] = [
                    'date' => $currentDate,
                    'isCurrentMonth' => $currentDate->format('m') === $date->format('m'),
                    'isToday' => $currentDate->format('Y-m-d') === (new DateTimeImmutable('today'))->format('Y-m-d'),
                    'isBookable' => !$this->isWeekendClosed($currentDate),
                     'reservations' => array_values(array_filter(
                         $reservations,
                         static fn (Reservation $reservation): bool => $reservation->getStartDateTime()->format('Y-m-d') === $currentDate->format('Y-m-d'),
                     )),
                     'timeBlocks' => array_values(array_filter(
                         $timeBlocks,
                         static fn (EmployeeTimeBlock $timeBlock): bool => $timeBlock->getStartDateTime()->format('Y-m-d') <= $currentDate->format('Y-m-d')
                             && $timeBlock->getEndDateTime()->format('Y-m-d') >= $currentDate->format('Y-m-d'),
                     )),
                     'agendaBlocks' => array_values(array_filter(
                         $agendaBlocks,
                         static fn (AgendaBlock $block): bool => $block->getStartDateTime()->format('Y-m-d') <= $currentDate->format('Y-m-d')
                             && $block->getEndDateTime()->format('Y-m-d') >= $currentDate->format('Y-m-d'),
                     )),
                 ];
            }

            $weeks[] = $days;
        }

        return $weeks;
    }

    private function isWeekendClosed(DateTimeImmutable $date): bool
    {
        return in_array((int) $date->format('N'), [6, 7], true);
    }

    /** @param list<Employee> $employees */
    private function prefillPublicReservationData(PublicReservationRequestFormData $data, Request $request, array $employees): void
    {
        $startDateTime = (string) $request->query->get('start', '');
        if ('' !== $startDateTime) {
            try {
                $data->startDateTime = new DateTimeImmutable($startDateTime);
            } catch (\Throwable) {
            }
        }

        $employeeId = (string) $request->query->get('employee', '');
        if ('' !== $employeeId) {
            foreach ($employees as $employee) {
                if ((string) $employee->getId() === $employeeId) {
                    $data->employee = $employee;
                    break;
                }
            }
        }
    }

    private function handlePublicReservationSubmission(PublicReservationRequestFormData $data, Company $company, ClientRepository $clientRepository, ReservationRepository $reservationRepository, EmployeeTimeBlockRepository $timeBlockRepository, EntityManagerInterface $entityManager, AvailabilityService $availabilityService, AgendaBuilder $agendaBuilder): ?Reservation
    {
        if ($this->isWeekendClosed($data->startDateTime)) {
            $this->addFlash('error', 'No se aceptan citas en sabado ni domingo.');

            return null;
        }

        $client = $clientRepository->findOneByCompanyAndPhone($company, $data->clientPhone);
        if (!$client instanceof Client) {
            $client = new Client($company, $data->clientName, $data->clientPhone);
            $entityManager->persist($client);
        } else {
            $client->rename($data->clientName);
            $client->changePhone($data->clientPhone);
        }

        try {
            $endDateTime = $data->startDateTime->add(new DateInterval(sprintf('PT%dM', $data->service->getDurationMinutes())));
            $availabilityService->assertAvailable($data->employee, $data->startDateTime, $endDateTime);

            $reservation = new Reservation($company, $client, $data->service, $data->employee, $data->startDateTime);
            $reservation->markPending();
            $reservation->changeInternalNotes($data->notes);
            $entityManager->persist($reservation);
            $entityManager->flush();

            $agendaBuilder->rebuildRange(
                $company,
                $data->startDateTime->setTime(0, 0),
                $data->startDateTime->setTime(23, 59, 59),
                [(string) $data->employee->getId()],
            );

            return $reservation;
        } catch (LogicException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return null;
        }
    }
}
