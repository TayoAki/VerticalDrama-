<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Option;
use App\Models\Vote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CastBallotRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'option_id' => ['required', 'integer', Rule::exists(Option::class, 'id')->where('vote_id', $this->vote()->id)],
        ];
    }

    public function option(): Option
    {
        return $this->vote()->options()->findOrFail($this->integer('option_id'));
    }

    private function vote(): Vote
    {
        /** @var Vote */
        return $this->route('vote');
    }
}
