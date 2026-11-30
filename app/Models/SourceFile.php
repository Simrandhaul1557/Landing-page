<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceFile extends Model
{
    protected $fillable = [
        'business_id', 'source_id', 'original_name', 'mime', 'size', 'path', 'is_image', 'error',
    ];

    protected $casts = [
        'is_image' => 'boolean',
        'size' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function url(): string
    {
        return '/storage/'.$this->path;
    }
}
