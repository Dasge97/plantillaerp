<?php

namespace App\Shared\Domain\Contract;

use App\Core\Company\Domain\Entity\Company;

interface CompanyAwareInterface
{
    public function getCompany(): Company;
}
