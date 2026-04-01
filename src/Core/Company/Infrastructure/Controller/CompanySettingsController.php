<?php

namespace App\Core\Company\Infrastructure\Controller;

use App\Core\Company\Infrastructure\Form\CompanySettingsFormData;
use App\Core\Company\Infrastructure\Form\CompanySettingsType;
use App\Core\User\Domain\Enum\UserRole;
use App\Shared\Infrastructure\Symfony\Controller\AuthenticatedUserTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/settings/company')]
final class CompanySettingsController extends AbstractController
{
    use AuthenticatedUserTrait;

    #[Route('', name: 'app_company_settings', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(UserRole::ADMIN->value);
        $company = $this->getAuthenticatedUser()->getCompany();
        $data = CompanySettingsFormData::fromEntity($company);
        $form = $this->createForm(CompanySettingsType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $company->rename($data->name);
            $company->changeSlug($data->slug);
            $company->changeTimezone($data->timezone);
            $company->changeCurrency($data->currency);
            $company->changeContactPhone($data->contactPhone);
            $company->changeBookingIntervalMinutes($data->bookingIntervalMinutes);
            $company->changeBrandPrimaryColor($data->brandPrimaryColor);
            $company->changeBrandAccentColor($data->brandAccentColor);

            $entityManager->flush();
            $this->addFlash('success', 'Configuracion de la instancia actualizada.');

            return $this->redirectToRoute('app_company_settings');
        }

        return $this->render('company/settings.html.twig', [
            'form' => $form->createView(),
            'company' => $company,
        ]);
    }
}
