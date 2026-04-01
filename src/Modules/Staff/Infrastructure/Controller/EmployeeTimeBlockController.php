<?php

namespace App\Modules\Staff\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use App\Modules\Scheduling\Application\AgendaBuilder;
use App\Modules\Staff\Infrastructure\Form\EmployeeTimeBlockFormData;
use App\Modules\Staff\Infrastructure\Form\EmployeeTimeBlockType;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/staff/time-blocks')]
final class EmployeeTimeBlockController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_staff_time_blocks_index', methods: ['GET'])]
    public function index(Request $request, EmployeeTimeBlockRepository $repository, EmployeeRepository $employeeRepository): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();
        $employeeId = (string) $request->query->get('employee', '');

        return $this->render('staff/time_blocks/index.html.twig', [
            'timeBlocks' => $repository->findByCompany($company, $employeeId !== '' ? $employeeId : null),
            'employees' => $employeeRepository->findByCompany($company),
            'selectedEmployeeId' => $employeeId,
        ]);
    }

    #[Route('/new', name: 'app_staff_time_blocks_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EmployeeRepository $employeeRepository, EmployeeTimeBlockRepository $repository, EntityManagerInterface $entityManager, AgendaBuilder $agendaBuilder): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();
        $data = new EmployeeTimeBlockFormData();
        $form = $this->createForm(EmployeeTimeBlockType::class, $data, [
            'employees' => $employeeRepository->findByCompany($company),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $timeBlock = new EmployeeTimeBlock($company, $data->employee, $data->type, $data->label, $data->startDateTime, $data->endDateTime, $data->notes);
                if ($repository->hasOverlap($data->employee, $data->startDateTime, $data->endDateTime)) {
                    $this->addFlash('error', 'El empleado ya tiene un bloqueo o ausencia en ese tramo.');
                } else {
                     $entityManager->persist($timeBlock);
                     $entityManager->flush();
                     $agendaBuilder->rebuildRange(
                         $company,
                         $data->startDateTime->setTime(0, 0),
                         $data->endDateTime->setTime(23, 59, 59),
                         [(string) $data->employee->getId()],
                     );
                    $this->addFlash('success', 'Bloqueo creado correctamente.');

                    return $this->redirectToRoute('app_staff_time_blocks_index');
                }
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('staff/time_blocks/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo bloqueo o ausencia',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_staff_time_blocks_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, EmployeeRepository $employeeRepository, EmployeeTimeBlockRepository $repository, EntityManagerInterface $entityManager, AgendaBuilder $agendaBuilder): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $timeBlock = $repository->find(Uuid::fromString($id));
        if (!$timeBlock instanceof EmployeeTimeBlock) {
            throw $this->createNotFoundException('Bloqueo no encontrado.');
        }

        $data = EmployeeTimeBlockFormData::fromEntity($timeBlock);
        $form = $this->createForm(EmployeeTimeBlockType::class, $data, [
            'employees' => $employeeRepository->findByCompany($this->getAuthenticatedUser()->getCompany()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                if ($repository->hasOverlap($data->employee, $data->startDateTime, $data->endDateTime, $timeBlock)) {
                    $this->addFlash('error', 'El empleado ya tiene un bloqueo o ausencia en ese tramo.');
                } else {
                     $timeBlock->update($data->employee, $data->type, $data->label, $data->startDateTime, $data->endDateTime, $data->notes);
                     $entityManager->flush();
                     $agendaBuilder->rebuildRange(
                         $timeBlock->getCompany(),
                         $data->startDateTime->setTime(0, 0),
                         $data->endDateTime->setTime(23, 59, 59),
                         [(string) $data->employee->getId()],
                     );
                    $this->addFlash('success', 'Bloqueo actualizado.');

                    return $this->redirectToRoute('app_staff_time_blocks_index');
                }
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('staff/time_blocks/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar bloqueo o ausencia',
            'timeBlock' => $timeBlock,
        ]);
    }
}
