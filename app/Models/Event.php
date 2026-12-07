<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    public const CATEGORIES = ['technology', 'careers', 'culture', 'sport', 'academic', 'community'];

    public const STATUSES = ['draft', 'published', 'cancelled'];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'category',
        'starts_at',
        'venue',
        'capacity',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlug($event->title, $event->getKey());
            }
        });
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Registrations already taken. Uses the eager-loaded count when it exists.
     */
    protected function placesTaken(): Attribute
    {
        return Attribute::get(
            fn (): int => (int) ($this->registrations_count ?? $this->registrations()->count())
        );
    }

    protected function placesLeft(): Attribute
    {
        return Attribute::get(fn (): int => max(0, $this->capacity - $this->places_taken));
    }

    /**
     * Derived from capacity, never stored: open, almost full, full, cancelled or draft.
     */
    protected function availability(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->status === 'cancelled') {
                return 'cancelled';
            }

            if ($this->status === 'draft') {
                return 'draft';
            }

            if ($this->places_left <= 0) {
                return 'full';
            }

            $almostFullThreshold = max(1, (int) ceil($this->capacity * 0.1));

            return $this->places_left <= $almostFullThreshold ? 'almost_full' : 'open';
        });
    }

    protected function isOpenForRegistration(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status === 'published' && $this->places_left > 0);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term): void {
            $inner->where('title', 'like', "%{$term}%")
                ->orWhere('venue', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            return $query;
        }

        return $query->where('category', $category);
    }

    /**
     * Availability is derived from the registrations table, so the filter is a subquery.
     */
    public function scopeAvailability(Builder $query, ?string $availability): Builder
    {
        $taken = '(select count(*) from registrations where registrations.event_id = events.id)';

        return match ($availability) {
            'available' => $query->whereRaw("{$taken} < events.capacity"),
            'full' => $query->whereRaw("{$taken} >= events.capacity"),
            default => $query,
        };
    }

    protected static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
