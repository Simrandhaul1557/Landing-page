<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteSection extends Model
{
    protected $fillable = [
        'site_id', 'key', 'type', 'position', 'heading', 'subheading',
        'body', 'items', 'status', 'flags', 'facts',
    ];

    protected $casts = [
        'items' => 'array',
        'flags' => 'array',
        'facts' => 'array',
        'position' => 'integer',
    ];

    public const TYPES = [
        'hero', 'about', 'services', 'pricing', 'gallery', 'hours', 'contact', 'footer',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SectionRevision::class)->latest();
    }

    public function snapshot(): array
    {
        return [
            'heading' => $this->heading,
            'subheading' => $this->subheading,
            'body' => $this->body,
            'items' => $this->items,
            'status' => $this->status,
            'flags' => $this->flags,
        ];
    }

    public function recordRevision(string $note): void
    {
        // The revision stores the state *before* the edit, so the history reads
        // as "what this section used to say".
        $this->revisions()->create([
            'payload' => $this->snapshot(),
            'note' => $note,
        ]);
    }
}
