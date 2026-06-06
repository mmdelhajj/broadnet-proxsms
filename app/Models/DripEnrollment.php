<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DripEnrollment extends Model
{
    protected $fillable = ['drip_campaign_id', 'contact_id', 'current_step', 'next_send_at', 'status'];

    protected $casts = ['next_send_at' => 'datetime'];

    public function dripCampaign(): BelongsTo
    {
        return $this->belongsTo(DripCampaign::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
