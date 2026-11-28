<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PushTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The Expo push token of one device a Viewer uses the app on. A token belongs
 * to one Viewer at a time: whoever registered it last.
 *
 * @property int $id
 * @property string $viewer_id
 * @property string $token
 * @property string $platform `ios` or `android`
 * @property-read Viewer $viewer
 */
#[Fillable(['viewer_id', 'token', 'platform'])]
class PushToken extends Model
{
    /** @use HasFactory<PushTokenFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Viewer, $this>
     */
    public function viewer(): BelongsTo
    {
        return $this->belongsTo(Viewer::class);
    }
}
