<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use DomainException;

final class AdultCharactersNotConfirmed extends DomainException
{
    public function __construct()
    {
        parent::__construct('Confirm that every character is 18 or older before publishing this Series.');
    }
}
