<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $download_link_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
#[Fillable(['download_link_id', 'ip_address', 'user_agent'])]
class Download extends Model
{
    const UPDATED_AT = null;

    /** @return BelongsTo<DownloadLink, $this> */
    public function downloadLink(): BelongsTo
    {
        return $this->belongsTo(DownloadLink::class);
    }
}
