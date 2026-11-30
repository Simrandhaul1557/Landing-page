<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Business extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'city', 'website', 'google_url', 'socials', 'status',
    ];

    protected $casts = [
        'socials' => 'array',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class)->latest();
    }

    public function files(): HasMany
    {
        return $this->hasMany(SourceFile::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class)->latest();
    }

    /**
     * Fields we build a website from.
     *
     * @return array<int, string>
     */
    public static function factFields(): array
    {
        return [
            'name', 'city', 'about', 'phone', 'email', 'address', 'website',
            'instagram', 'facebook', 'hours', 'service', 'price', 'year',
        ];
    }

    /**
     * Fields where two different values are a disagreement to resolve.
     *
     * @return array<int, string>
     */
    public static function conflictFields(): array
    {
        return ['name', 'city', 'about', 'phone', 'email', 'address', 'website', 'year'];
    }

    /**
     * Fields that are naturally a list: every value is kept, no winner needed.
     *
     * @return array<int, string>
     */
    public static function listFields(): array
    {
        return ['service', 'price', 'hours', 'instagram', 'facebook'];
    }

    /**
     * Every accepted value for a list field, newest evidence first.
     *
     * @return Collection<int, string>
     */
    public function valuesFor(string $field): Collection
    {
        return $this->facts()
            ->where('field', $field)
            ->whereIn('status', ['chosen', 'proposed'])
            ->orderBy('id')
            ->get()
            ->unique('normalized')
            ->values()
            ->pluck('value');
    }

    /**
     * The one value we trust for a field: an explicitly chosen fact, or the only
     * proposed value. Conflicting values are never merged silently.
     */
    public function approvedFact(string $field): ?Fact
    {
        $facts = $this->facts()
            ->where('field', $field)
            ->whereIn('status', ['chosen', 'proposed'])
            ->get();

        if ($facts->isEmpty()) {
            return null;
        }

        $chosen = $facts->firstWhere('status', 'chosen');
        if ($chosen) {
            return $chosen;
        }

        return $facts->pluck('normalized')->unique()->count() === 1 ? $facts->first() : null;
    }

    /**
     * @return Collection<string, string>
     */
    public function approvedFacts(): Collection
    {
        $approved = collect();
        foreach (static::conflictFields() as $field) {
            if ($fact = $this->approvedFact($field)) {
                $approved->put($field, $fact->value);
            }
        }

        return $approved;
    }

    /**
     * Fields whose sources disagree and nobody has picked a winner yet.
     *
     * @return array<string, Collection<int, Fact>>
     */
    public function conflicts(): array
    {
        $conflicts = [];

        foreach (static::conflictFields() as $field) {
            $facts = $this->facts()
                ->where('field', $field)
                ->whereIn('status', ['chosen', 'proposed'])
                ->orderBy('confidence', 'desc')
                ->get();

            if ($facts->pluck('normalized')->unique()->count() > 1) {
                $conflicts[$field] = $facts;
            }
        }

        return $conflicts;
    }

    public function photoUrls(): array
    {
        return $this->files()
            ->where('is_image', true)
            ->get()
            ->map(fn (SourceFile $file) => '/storage/'.$file->path)
            ->values()
            ->all();
    }
}
