<?php

namespace App\Core\Company\Domain\Entity;

use App\Core\Company\Infrastructure\Persistence\Doctrine\CompanyRepository;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: CompanyRepository::class)]
#[ORM\Table(name: 'companies')]
#[ORM\UniqueConstraint(name: 'uniq_company_slug', columns: ['slug'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['slug'])]
class Company
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(length: 80)]
    private string $slug;

    #[ORM\Column(length: 80)]
    private string $timezone = 'Europe/Madrid';

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $contactPhone = null;

    #[ORM\Column(options: ['default' => 30])]
    private int $bookingIntervalMinutes = 30;

    #[ORM\Column(length: 7)]
    private string $brandPrimaryColor = '#285943';

    #[ORM\Column(length: 7)]
    private string $brandAccentColor = '#17382B';

    public function __construct(string $name, string $slug)
    {
        $this->id = new UuidV7();
        $this->name = trim($name);
        $this->slug = trim($slug);
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function changeSlug(string $slug): void
    {
        $this->slug = trim($slug);
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function changeTimezone(string $timezone): void
    {
        $this->timezone = trim($timezone);
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function changeCurrency(string $currency): void
    {
        $currency = strtoupper(trim($currency));
        if (3 !== strlen($currency)) {
            throw new InvalidArgumentException('Currency must use ISO-4217 format.');
        }

        $this->currency = $currency;
    }

    public function getContactPhone(): ?string
    {
        return $this->contactPhone;
    }

    public function changeContactPhone(?string $contactPhone): void
    {
        $this->contactPhone = null === $contactPhone || '' === trim($contactPhone) ? null : trim($contactPhone);
    }

    public function getBookingIntervalMinutes(): int
    {
        return $this->bookingIntervalMinutes;
    }

    public function changeBookingIntervalMinutes(int $bookingIntervalMinutes): void
    {
        if ($bookingIntervalMinutes <= 0) {
            throw new InvalidArgumentException('Booking interval must be positive.');
        }

        $this->bookingIntervalMinutes = $bookingIntervalMinutes;
    }

    public function getBrandPrimaryColor(): string
    {
        return $this->brandPrimaryColor;
    }

    public function changeBrandPrimaryColor(string $brandPrimaryColor): void
    {
        $this->brandPrimaryColor = $this->normalizeHexColor($brandPrimaryColor);
    }

    public function getBrandAccentColor(): string
    {
        return $this->brandAccentColor;
    }

    public function changeBrandAccentColor(string $brandAccentColor): void
    {
        $this->brandAccentColor = $this->normalizeHexColor($brandAccentColor);
    }

    public function __toString(): string
    {
        return $this->name;
    }

    private function normalizeHexColor(string $color): string
    {
        $color = strtoupper(trim($color));
        if (!preg_match('/^#[0-9A-F]{6}$/', $color)) {
            throw new InvalidArgumentException('Color must use hexadecimal format.');
        }

        return $color;
    }
}
