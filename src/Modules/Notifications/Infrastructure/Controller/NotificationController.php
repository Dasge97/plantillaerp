<?php

namespace App\Modules\Notifications\Infrastructure\Controller;

use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Notifications\Application\NotificationService;
use App\Modules\Notifications\Application\NotificationSettingsProvider;
use App\Modules\Notifications\Domain\Enum\NotificationChannel;
use App\Modules\Notifications\Domain\Enum\NotificationType;
use App\Modules\Notifications\Infrastructure\Persistence\Doctrine\NotificationLogRepository;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/notifications')]
final class NotificationController extends AbstractController
{
    use AuthenticatedUserTrait;

    public function __construct(
        private readonly NotificationSettingsProvider $settingsProvider,
        private readonly NotificationService $notificationService,
        private readonly NotificationLogRepository $notificationLogRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_notifications_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();
        $settings = $this->settingsProvider->getOrCreate($company);

        $form = $this->createFormBuilder($settings)
            ->add('smsEnabled', CheckboxType::class, ['label' => 'SMS', 'required' => false])
            ->add('emailEnabled', CheckboxType::class, ['label' => 'Email', 'required' => false])
            ->add('reminderEnabled', CheckboxType::class, ['label' => 'Recordatorios de reservas', 'required' => false])
            ->add('reminderHours', IntegerType::class, [
                'label' => 'Horas antes de la cita',
                'required' => true,
                'empty_data' => (string) $settings->getReminderHours(),
            ])
            ->add('confirmationEnabled', CheckboxType::class, ['label' => 'Confirmaciones', 'required' => false])
            ->add('cancellationEnabled', CheckboxType::class, ['label' => 'Cancelaciones', 'required' => false])
            ->add('stockLowEnabled', CheckboxType::class, ['label' => 'Alertas de stock bajo', 'required' => false])
            ->add('save', SubmitType::class, ['label' => 'Guardar ajustes'])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $settings->update(
                $data->isSmsEnabled(),
                $data->isEmailEnabled(),
                $data->isReminderEnabled(),
                $data->getReminderHours(),
                $data->isConfirmationEnabled(),
                $data->isCancellationEnabled(),
                $data->isStockLowEnabled(),
            );
            $this->entityManager->flush();
            $this->addFlash('success', 'Ajustes guardados.');

            return $this->redirectToRoute('app_notifications_index');
        }

        $logs = $this->notificationLogRepository->findBy([], ['createdAt' => 'DESC'], 50);

        $testForm = $this->createFormBuilder()
            ->add('type', ChoiceType::class, [
                'label' => 'Tipo',
                'choices' => [
                    'Confirmación' => NotificationType::CONFIRMATION->value,
                    'Cancelación' => NotificationType::CANCELLATION->value,
                    'Recordatorio' => NotificationType::REMINDER->value,
                    'Stock bajo' => NotificationType::STOCK_LOW->value,
                ],
            ])
            ->add('channel', ChoiceType::class, [
                'label' => 'Canal',
                'choices' => [
                    'SMS (mock)' => NotificationChannel::SMS->value,
                    'Email (mock)' => NotificationChannel::EMAIL->value,
                ],
            ])
            ->add('recipient', TextType::class, ['label' => 'Destinatario (tel/email)', 'required' => false])
            ->add('message', TextareaType::class, ['label' => 'Mensaje / datos', 'required' => false])
            ->add('send', SubmitType::class, ['label' => 'Enviar prueba'])
            ->getForm();

        $testForm->handleRequest($request);
        if ($testForm->isSubmitted() && $testForm->isValid()) {
            $data = $testForm->getData();
            $this->notificationService->sendManual(
                $company,
                NotificationType::from($data['type']),
                NotificationChannel::from($data['channel']),
                $data['recipient'] ?: null,
                ['message' => $data['message'] ?? 'Prueba'],
            );
            $this->addFlash('success', 'Notificación de prueba registrada (mock).');

            return $this->redirectToRoute('app_notifications_index');
        }

        return $this->render('notifications/index.html.twig', [
            'form' => $form->createView(),
            'testForm' => $testForm->createView(),
            'logs' => $logs,
        ]);
    }
}
