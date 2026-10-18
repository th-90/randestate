<?php

namespace App\Models;

use App\Support\DlsName;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'title_en', 'slug', 'description', 'description_en', 'price', 'size',
        'bedrooms', 'bathrooms', 'property_type_id', 'image', 'images',
        'governorate_id', 'directorate_id', 'village', 'basin',
        'neighborhood', 'plot_number', 'is_featured', 'is_published',
        'dls_district', 'village_code', 'basin_number', 'neighborhood_number',
        'dls_district_en', 'village_en', 'basin_en', 'neighborhood_en',
        'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'size' => 'integer',
            'images' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep the slug unique by suffixing a counter when a title repeats.
        static::saving(function (Property $property) {
            if (blank($property->slug)) {
                $base = Str::slug($property->title) ?: 'property';

                // 'featured' is a reserved route (GET /api/properties/featured);
                // a property with that slug would be unreachable as a detail page.
                if ($base === 'featured') {
                    $base = 'featured-1';
                }

                $slug = $base;
                $i = 1;

                while (static::where('slug', $slug)->whereKeyNot($property->getKey())->exists()) {
                    $slug = $base.'-'.(++$i);
                }

                $property->slug = $slug;
            }

            // Keep the English DLS renderings in sync so the search scope can
            // match English terms in SQL (see the search scope below).
            $property->dls_district_en = DlsName::toEnglish((string) $property->dls_district) ?: null;
            $property->village_en = DlsName::toEnglish((string) $property->village) ?: null;
            $property->basin_en = DlsName::toEnglish((string) $property->basin) ?: null;
            $property->neighborhood_en = DlsName::toEnglish((string) $property->neighborhood) ?: null;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Cover image URL for listing cards. Falls back to the first gallery image
     * so a listing is never rendered without a thumbnail.
     */
    public function getImageUrlAttribute(): ?string
    {
        return $this->toPublicUrl($this->image) ?? $this->galleryUrls()[0] ?? null;
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        $paths = $this->images ?? [];

        return array_values(array_filter(array_map($this->toPublicUrl(...), $paths)));
    }

    /**
     * Filament stores uploads on the `public` disk, so stored paths are relative
     * to it. Values that are already absolute are passed through untouched.
     */
    private function toPublicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function directorate(): BelongsTo
    {
        return $this->belongsTo(Directorate::class);
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Free-text match across the description fields a buyer would search by,
     * plus the optional plot number. Both languages are searched: the Arabic
     * columns and the stored English renderings (title_en, …_en).
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('title', 'like', $like)
                ->orWhere('title_en', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('description_en', 'like', $like)
                ->orWhere('village', 'like', $like)
                ->orWhere('village_en', 'like', $like)
                ->orWhere('basin', 'like', $like)
                ->orWhere('basin_en', 'like', $like)
                ->orWhere('neighborhood', 'like', $like)
                ->orWhere('neighborhood_en', 'like', $like)
                ->orWhere('dls_district', 'like', $like)
                ->orWhere('dls_district_en', 'like', $like)
                ->orWhere('plot_number', 'like', $like);
        });
    }
}
