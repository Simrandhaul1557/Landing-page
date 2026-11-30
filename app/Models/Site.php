<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = [
        'business_id', 'slug', 'status', 'mode', 'theme', 'meta', 'published_at', 'last_error',
    ];

    protected $casts = [
        'theme' => 'array',
        'meta' => 'array',
        'published_at' => 'datetime',
    ];

    public const THEMES = [
        'sage' => ['name' => 'Sage', 'accent' => '#2f6f5e', 'paper' => '#f7f5ef', 'ink' => '#1e2620'],
        'clay' => ['name' => 'Clay', 'accent' => '#a8503b', 'paper' => '#fbf6f1', 'ink' => '#2a211c'],
        'ink' => ['name' => 'Ink', 'accent' => '#3b55d1', 'paper' => '#f5f6fb', 'ink' => '#161a2b'],
        'dusk' => ['name' => 'Dusk', 'accent' => '#7a5bd6', 'paper' => '#f7f4fd', 'ink' => '#211b34'],
        'mono' => ['name' => 'Mono', 'accent' => '#1f1f1f', 'paper' => '#f6f6f4', 'ink' => '#141414'],
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SiteSection::class)->orderBy('position');
    }

    public function themeValue(): array
    {
        $key = $this->theme['palette'] ?? 'sage';
        $palette = static::THEMES[$key] ?? static::THEMES['sage'];
        $palette['key'] = $key;
        $palette['font'] = ($this->theme['font'] ?? 'serif') === 'sans' ? 'sans' : 'serif';

        return $palette;
    }

    public function publicPath(): string
    {
        return '/s/'.$this->slug;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at !== null;
    }

    /**
     * Sections that are safe to show publicly: hand-written placeholders stay hidden.
     */
    public function visibleSections(): HasMany
    {
        return $this->sections()->where('status', 'ready');
    }
}
