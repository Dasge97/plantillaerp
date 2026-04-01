<?php

namespace App\Modules\Notifications\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Notifications\Domain\Entity\NotificationSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NotificationSettings>
 */
final class NotificationSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NotificationSettings::class);
    }

    public function findOneByCompany(Company $company): ?NotificationSettings
    {
        return $this->findOneBy(['company' => $company]);
    }
}
