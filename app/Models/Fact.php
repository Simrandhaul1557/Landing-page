<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fact extends Model
{
    protected $fillable = [
        'business_id', 'source_id', 'field', 'value', 'normalized', 'quote',
        'origin', 'confidence', 'status', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'confidence' => 'float',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }
}
