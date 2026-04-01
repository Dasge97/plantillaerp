<?php

namespace App\Core\Company\Infrastructure\Form;

use App\Core\Company\Domain\Entity\Company;

final class CompanySettingsFormData
{
    public string $name = '';

    public string $slug = '';

    public string $timezone = 'Europe/Madrid';

    public string $currency = 'EUR';

    public ?string $contactPhone = null;

    public int $bookingIntervalMinutes = 30;

    public string $brandPrimaryColor = '#285943';

    public string $brandAccentColor = '#17382B';

    public static function fromEntity(Company $company): self
    {
        $data = new self();
        $data->name = $company->getName();
        $data->slug = $company->getSlug();
        $data->timezone = $company->getTimezone();
        $data->currency = $company->getCurrency();
        $data->contactPhone = $company->getContactPhone();
        $data->bookingIntervalMinutes = $company->getBookingIntervalMinutes();
        $data->brandPrimaryColor = $company->getBrandPrimaryColor();
        $data->brandAccentColor = $company->getBrandAccentColor();

        return $data;
    }
}
