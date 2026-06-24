<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthIndex extends Model
{
    protected $table = 'health_indexes';

    protected $fillable = [
        'reading_id',
        'device_id',
        'health_index',
        'remaining_life',
        'condition',
    ];

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }
}
