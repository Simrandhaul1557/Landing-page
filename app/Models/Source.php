<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'business_id', 'kind', 'label', 'url', 'status', 'http_status',
        'content', 'meta', 'error', 'injection_flags', 'fetched_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'injection_flags' => 'array',
        'fetched_at' => 'datetime',
        'http_status' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(SourceFile::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function isUsable(): bool
    {
        return $this->status === 'ok' && filled($this->content);
    }

    public function hasInjectionWarning(): bool
    {
        return ! empty($this->injection_flags);
    }
}
