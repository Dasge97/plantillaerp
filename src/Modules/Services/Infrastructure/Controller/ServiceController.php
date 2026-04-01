<?php

namespace App\Modules\Services\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Services\Infrastructure\Form\ServiceFormData;
use App\Modules\Services\Infrastructure\Form\ServiceType;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Modules\Services\Infrastructure\Security\Voter\ServiceVoter;
use App\Shared\Domain\ValueObject\Money;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/services')]
final class ServiceController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_services_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        $user = $this->getAuthenticatedUser();

        return $this->render('services/index.html.twig', [
            'services' => $serviceRepository->findVisibleForUser($user),
            'isAdmin' => in_array(UserRole::ADMIN->value, $user->getRoles(), true),
        ]);
    }

    #[Route('/new', name: 'app_services_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $user = $this->getAuthenticatedUser();
        $data = new ServiceFormData();
        $form = $this->createForm(ServiceType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service = new Service($user->getCompany(), $data->name, new Money($data->priceAmountInCents), $data->durationMinutes);
            if (!$data->isActive) {
                $service->deactivate();
            }

            $entityManager->persist($service);
            $entityManager->flush();

            $this->addFlash('success', 'Servicio creado correctamente.');

            return $this->redirectToRoute('app_services_index');
        }

        return $this->render('services/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo servicio',
        ]);
    }

    #[Route('/{id}', name: 'app_services_show', methods: ['GET'])]
    public function show(string $id, ServiceRepository $serviceRepository): Response
    {
        $service = $this->findService($serviceRepository, $id);
        $this->denyAccessUnlessGranted(ServiceVoter::VIEW, $service);

        return $this->render('services/show.html.twig', [
            'service' => $service,
            'isAdmin' => in_array(UserRole::ADMIN->value, $this->getAuthenticatedUser()->getRoles(), true),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_services_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, ServiceRepository $serviceRepository, EntityManagerInterface $entityManager): Response
    {
        $service = $this->findService($serviceRepository, $id);
        $this->denyAccessUnlessGranted(ServiceVoter::EDIT, $service);
        $data = ServiceFormData::fromEntity($service);
        $form = $this->createForm(ServiceType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $service->rename($data->name);
            $service->redefine(new Money($data->priceAmountInCents), $data->durationMinutes);
            $data->isActive ? $service->activate() : $service->deactivate();
            $entityManager->flush();

            $this->addFlash('success', 'Servicio actualizado.');

            return $this->redirectToRoute('app_services_show', ['id' => (string) $service->getId()]);
        }

        return $this->render('services/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar servicio',
            'service' => $service,
        ]);
    }

    private function findService(ServiceRepository $serviceRepository, string $id): Service
    {
        $service = $serviceRepository->find(Uuid::fromString($id));
        if (!$service instanceof Service) {
            throw $this->createNotFoundException('Servicio no encontrado.');
        }

        return $service;
    }
}
