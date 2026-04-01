<?php

namespace App\Modules\Notifications\Application;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Notifications\Domain\Entity\NotificationSettings;
use App\Modules\Notifications\Infrastructure\Persistence\Doctrine\NotificationSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;

final class NotificationSettingsProvider
{
    public function __construct(
        private readonly NotificationSettingsRepository $settingsRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getOrCreate(Company $company): NotificationSettings
    {
        $settings = $this->settingsRepository->findOneByCompany($company);
        if (!$settings) {
            $settings = new NotificationSettings($company);
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $settings;
    }
}
