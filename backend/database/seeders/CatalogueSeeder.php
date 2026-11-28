<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalogue\CutKind;
use App\Domain\Catalogue\CutStatus;
use App\Domain\Catalogue\SaveSeries;
use App\Domain\Catalogue\SeriesStatus;
use App\Domain\Catalogue\Trope;
use App\Models\Series;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * The playbook's launch slate: Miss Malfoid (Live, 20 Episodes from the
 * season table) and five Coming soon Series. Safe to run again: it updates
 * what it created instead of adding more.
 *
 * Miss Malfoid's Cuts point at placeholder Bunny GUIDs, so they list as
 * ready but won't play until Staff paste real video IDs in the CMS.
 */
final class CatalogueSeeder extends Seeder
{
    /**
     * Miss Malfoid's season, from the story sheet (playbook p. 11): number => [title, Cliffhanger second].
     */
    private const array MISS_MALFOID_SEASON = [
        1 => ['Accident #1', 55],              // She trips into Harry's arms at the welcome feast; McGonagall pairs them.
        2 => ['The Shrinking Spell', 54],      // Her shrinking spell bounces back.
        3 => ['The Mirror of Erised', 56],
        4 => ['Love Potion', 53],              // It turns her into a kitten.
        5 => ['Accio, Harry', 55],             // Accio yanks Harry across the Great Hall.
        6 => ['Developing', 57],               // Rita develops the Mirror photo.
        7 => ['Engagement Announced', 58],     // The Prophet: "Malfoy–Nott Engagement Announced".
        8 => ['The Howler', 56],               // A Howler confirms the match; Theo kneels with a ring.
        9 => ['Madly in Love', 54],            // "We'll make everyone believe we're madly in love."
        10 => ['The Duel', 55],                // A Confunded Harry challenges Theo to a duel.
        11 => ['In Harry’s Body', 53],         // She wakes up in Harry's body.
        12 => ['The Last Page', 56],           // Her notebook's last page.
        13 => ['Pansy Knows', 55],             // Pansy realizes Harry knows.
        14 => ['The Inside Source', 54],       // Céleste is the Prophet's inside source.
        15 => ['Caught on Film', 57],          // Céleste photographs the kitten turning back.
        16 => ['The Wedding Date', 55],        // Narcissa sets the wedding date.
        17 => ['Rita’s Deal', 56],             // Rita offers a deal.
        18 => ['The Badge', 54],               // Harry hands in his House Unity badge.
        19 => ['Auror Training', 55],          // Harry leaves for Auror training.
        20 => ['Not an Accident', 58],         // "That one wasn't an accident."
    ];

    public function run(SaveSeries $saveSeries): void
    {
        $missMalfoid = $saveSeries(Series::firstOrNew(['slug' => 'miss-malfoid']), [
            'title' => 'Miss Malfoid',
            'world' => 'Harry Potter',
            'trope' => Trope::EnemiesToLovers,
            'synopsis' => 'Eighth year at Hogwarts. The Malfoy heiress is promised to Theo Nott, yet she keeps falling into Harry Potter’s arms, one accident at a time.',
            'status' => SeriesStatus::Live,
            'drops_at' => '2026-11-01 17:00:00',
            'free_episode_count' => 7,
            'sort_order' => 1,
        ], adultCharactersConfirmed: true, aiGeneratedDisclosed: true);

        foreach (self::MISS_MALFOID_SEASON as $number => [$title, $cliffhangerAt]) {
            // The season dropped one Episode a day from November 1.
            $dropsAt = CarbonImmutable::parse('2026-11-01 17:00:00', 'UTC')->addDays($number - 1);

            $episode = $missMalfoid->episodes()->updateOrCreate(['number' => $number], [
                'title' => $title,
                'cliffhanger_at_seconds' => $cliffhangerAt,
                'drops_at' => $dropsAt,
            ]);

            foreach (CutKind::cases() as $index => $kind) {
                $episode->cuts()->updateOrCreate(['kind' => $kind], [
                    'bunny_video_id' => sprintf('00000000-5eed-4000-8000-%010d%02d', $number, $index + 1),
                    'status' => CutStatus::Ready,
                    'status_changed_at' => $dropsAt,
                ]);
            }
        }

        foreach ($this->comingSoon() as $sortOrder => $series) {
            $saveSeries(Series::firstOrNew(['slug' => $series['slug']]), [
                ...$series,
                'status' => SeriesStatus::ComingSoon,
                'free_episode_count' => 7,
                'sort_order' => $sortOrder + 2,
            ], adultCharactersConfirmed: false);
        }
    }

    /**
     * The other five Worlds of the playbook's catalogue (p. 4), one per Trope.
     *
     * @return list<array<string, mixed>>
     */
    private function comingSoon(): array
    {
        return [
            [
                'slug' => 'family-business',
                'title' => 'Family Business',
                'world' => 'Supernatural',
                'trope' => Trope::FoundFamily,
                'synopsis' => 'Sam and Dean take in a hunter who has lost everyone, and the Impala finally needs a third seat.',
                'drops_at' => '2027-01-15 17:00:00',
            ],
            [
                'slug' => 'between-brothers',
                'title' => 'Between Brothers',
                'world' => 'The Vampire Diaries',
                'trope' => Trope::LoveTriangle,
                'synopsis' => 'Elena’s first year at Whitmore College, and both Salvatore brothers have enrolled: one to protect her, one to make her choose.',
                'drops_at' => '2027-02-12 17:00:00',
            ],
            [
                'slug' => 'the-other-detective',
                'title' => 'The Other Detective',
                'world' => 'Sherlock Holmes',
                'trope' => Trope::RivalsToPartners,
                'synopsis' => 'A rival consulting detective opens an office across Baker Street, and Sherlock must work with her to catch the killer framing them both.',
                'drops_at' => '2027-03-12 17:00:00',
            ],
            [
                'slug' => 'the-further-between-us',
                'title' => 'The Further Between Us',
                'world' => 'Insidious',
                'trope' => Trope::HauntedAu,
                'synopsis' => 'At art college, Dalton Lambert keeps painting a red door, and his roommate keeps sleepwalking through it.',
                'drops_at' => '2027-04-09 17:00:00',
            ],
            [
                'slug' => 'the-witch-of-latveria',
                'title' => 'The Witch of Latveria',
                'world' => 'Marvel',
                'trope' => Trope::CrossoverWhatIf,
                'synopsis' => 'What if Wanda fled to Latveria, Doctor Doom offered her a crown, and the spy sent to bring her home was Natasha Romanoff?',
                'drops_at' => '2027-05-07 17:00:00',
            ],
        ];
    }
}
