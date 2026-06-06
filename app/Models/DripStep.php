<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DripStep extends Model
{
    protected $fillable = ['drip_campaign_id', 'position', 'delay_minutes', 'body'];

    public function dripCampaign(): BelongsTo
    {
        return $this->belongsTo(DripCampaign::class);
    }
}
