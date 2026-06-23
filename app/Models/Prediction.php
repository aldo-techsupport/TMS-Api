<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    protected $fillable = [
        'reading_id',
        'device_id',
        'predicted_current',
        'spike_status',
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }
}
