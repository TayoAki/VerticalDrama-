<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Votes\SaveVote;
use App\Models\Series;
use App\Models\Vote;
use Illuminate\Database\Seeder;

/**
 * An open Vote on each of Miss Malfoid's Free episodes (1–7), asking what
 * happens next at its Cliffhanger. Run it after `CatalogueSeeder`. Safe to
 * run again: it updates the Votes it created instead of adding more.
 *
 * The questions and Options are drafts written to fit each Episode's title
 * and Cliffhanger; Staff should replace them with the story sheet's.
 */
final class VoteSeeder extends Seeder
{
    /**
     * Episode number => [question, Option 1, Option 2].
     */
    private const array MISS_MALFOID_VOTES = [
        1 => ['Paired with Harry for the year. What does she do?', '“Professor, I want a new partner.”', 'She shrinks his ego. Literally.'],
        2 => ['Three inches tall, in Harry’s hand. What does she say?', '“Put me down, Potter. Now.”', '“Not a word of this to anyone.”'],
        3 => ['Harry catches her at the Mirror of Erised. What does she tell him?', '“It shows me top of the year. Obviously.”', '“It showed me you. Don’t make it weird.”'],
        4 => ['She’s a kitten, and only Harry knows. What does he do?', 'He smuggles her into Gryffindor Tower.', 'He carries her straight to Madam Pomfrey.'],
        5 => ['Harry lands at her feet in front of the whole Great Hall. Her move?', '“I was summoning my wand, Potter.”', 'She helps him up and doesn’t let go.'],
        6 => ['Rita Skeeter has a photo of them at the Mirror. What does she do?', 'She offers Rita a bigger story.', 'She warns Harry before it prints.'],
        7 => ['The Prophet says she’s marrying Theo Nott. What does she do?', '“It’s true. Theo and I are engaged.”', 'She runs to find Harry before he reads it.'],
    ];

    public function run(SaveVote $saveVote): void
    {
        $episodes = Series::query()->where('slug', 'miss-malfoid')->firstOrFail()
            ->episodes()
            ->whereIn('number', array_keys(self::MISS_MALFOID_VOTES))
            ->get();

        foreach ($episodes as $episode) {
            [$question, $first, $second] = self::MISS_MALFOID_VOTES[$episode->number];

            $saveVote(Vote::query()->firstOrNew(['episode_id' => $episode->id]), $episode, $question, [$first, $second]);
        }
    }
}
