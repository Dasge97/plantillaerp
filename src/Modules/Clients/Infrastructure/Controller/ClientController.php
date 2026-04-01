<?php

namespace App\Modules\Clients\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Clients\Infrastructure\Form\ClientFormData;
use App\Modules\Clients\Infrastructure\Form\ClientType;
use App\Modules\Clients\Infrastructure\Persistence\Doctrine\ClientRepository;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/clients')]
final class ClientController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_clients_index', methods: ['GET'])]
    public function index(ClientRepository $clientRepository): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $user = $this->getAuthenticatedUser();

        return $this->render('clients/index.html.twig', [
            'clients' => $clientRepository->findByCompany($user->getCompany()),
        ]);
    }

    #[Route('/new', name: 'app_clients_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $data = new ClientFormData();
        $form = $this->createForm(ClientType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $client = new Client($this->getAuthenticatedUser()->getCompany(), $data->name, $data->phone, $data->notes);
            $entityManager->persist($client);
            $entityManager->flush();

            $this->addFlash('success', 'Cliente creado correctamente.');

            return $this->redirectToRoute('app_clients_index');
        }

        return $this->render('clients/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nuevo cliente',
        ]);
    }

    #[Route('/{id}', name: 'app_clients_show', methods: ['GET'])]
    public function show(string $id, ClientRepository $clientRepository, ReservationRepository $reservationRepository): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $client = $clientRepository->find(Uuid::fromString($id));
        if (!$client instanceof Client) {
            throw $this->createNotFoundException('Cliente no encontrado.');
        }

        return $this->render('clients/show.html.twig', [
            'client' => $client,
            'upcomingReservations' => $reservationRepository->findUpcomingForClient($client),
            'reservationHistory' => $reservationRepository->findHistoryForClient($client),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_clients_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, ClientRepository $clientRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $client = $clientRepository->find(Uuid::fromString($id));
        if (!$client instanceof Client) {
            throw $this->createNotFoundException('Cliente no encontrado.');
        }

        $data = ClientFormData::fromEntity($client);
        $form = $this->createForm(ClientType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $client->rename($data->name);
            $client->changePhone($data->phone);
            $client->changeNotes($data->notes);
            $entityManager->flush();

            $this->addFlash('success', 'Cliente actualizado.');

            return $this->redirectToRoute('app_clients_index');
        }

        return $this->render('clients/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Editar cliente',
            'client' => $client,
        ]);
    }
}
