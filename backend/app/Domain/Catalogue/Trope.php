<?php

declare(strict_types=1);

namespace App\Domain\Catalogue;

/**
 * The story shape a Series is filed under in Discover. Discover lists its
 * sections in the order the cases are declared here.
 */
enum Trope: string
{
    case EnemiesToLovers = 'enemies_to_lovers';
    case FoundFamily = 'found_family';
    case LoveTriangle = 'love_triangle';
    case RivalsToPartners = 'rivals_to_partners';
    case HauntedAu = 'haunted_au';
    case CrossoverWhatIf = 'crossover_what_if';

    public function label(): string
    {
        return match ($this) {
            self::EnemiesToLovers => 'Enemies to lovers',
            self::FoundFamily => 'Found family',
            self::LoveTriangle => 'Love triangle',
            self::RivalsToPartners => 'Rivals to partners',
            self::HauntedAu => 'Haunted AU',
            self::CrossoverWhatIf => 'Crossover what-if',
        };
    }
}
