<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

/**
 * Where a Cut's Bunny Stream video is in encoding. Only a ready Cut can play.
 */
enum CutStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Processing',
            self::Ready => 'Ready',
            self::Failed => 'Failed',
        };
    }
}
