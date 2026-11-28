<?php

declare(strict_types=1);

namespace App\Domain\Viewers;

use App\Models\Viewer;

final readonly class Registration
{
    public function __construct(
        public Viewer $viewer,
        public string $token,
    ) {}
}
