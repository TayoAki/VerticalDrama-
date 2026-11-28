<?php

declare(strict_types=1);

namespace App\Domain\Trust;

/**
 * Why a Viewer reported an Episode (flow 20).
 */
enum ReportReason: string
{
    case IntellectualProperty = 'intellectual_property';
    case LooksUnder18 = 'looks_under_18';
    case AdultContent = 'adult_content';
    case NotForMe = 'not_for_me';
    case Other = 'other';

    /** How Staff see it in the queue. */
    public function label(): string
    {
        return match ($this) {
            self::IntellectualProperty => 'Intellectual property',
            self::LooksUnder18 => 'Character looks under 18',
            self::AdultContent => 'Adult content',
            self::NotForMe => 'Not for me',
            self::Other => 'Something else',
        };
    }

    /** Reports Staff should look at first: a rights holder's claim, or a possible minor. */
    public function isUrgent(): bool
    {
        return $this === self::IntellectualProperty || $this === self::LooksUnder18;
    }
}
