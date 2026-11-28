<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

use DomainException;

final class AiGenerationNotDisclosed extends DomainException
{
    public function __construct()
    {
        parent::__construct('Tick “Includes AI-generated content” before publishing this Series.');
    }
}
