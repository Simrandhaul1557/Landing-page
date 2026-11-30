<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiRun extends Model
{
    protected $fillable = [
        'business_id', 'site_id', 'kind', 'driver', 'status', 'error', 'duration_ms', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'duration_ms' => 'integer',
    ];
}
