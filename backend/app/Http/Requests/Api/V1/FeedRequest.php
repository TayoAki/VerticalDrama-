<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

final class FeedRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'from_episode' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** The Episode the feed should start at, when the app jumps to one. */
    public function fromEpisode(): ?int
    {
        return $this->filled('from_episode') ? $this->integer('from_episode') : null;
    }
}
