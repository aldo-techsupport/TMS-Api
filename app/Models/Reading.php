<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reading extends Model
{
    protected $fillable = [
        'device_id',
        'measured_at',
        'voltage',
        'current',
        'power',
        'energy',
        'frequency',
        'power_factor',
        'temperature',
    ];

    protected $casts = [
        'measured_at' => 'datetime',
    ];

    public function prediction(): HasOne
    {
        return $this->hasOne(Prediction::class);
    }

    public function healthIndex(): HasOne
    {
        return $this->hasOne(HealthIndex::class);
    }
}
