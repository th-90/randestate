<?php

namespace App\Http\Resources;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Property
 */
class PropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_en' => $this->title_en,
            'slug' => $this->slug,
            'description' => $this->description,
            'description_en' => $this->description_en,
            'price' => (float) $this->price,
            'size' => $this->size,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'image' => $this->image_url,
            'images' => $this->galleryUrls(),
            // Cast so an empty map serialises as `{}` (object), never `[]` —
            // the field's JSON type must not flip between rows.
            'image_variants' => (object) $this->imageVariants(),
            'village' => $this->village,
            'basin' => $this->basin,
            'neighborhood' => $this->neighborhood,
            'dls_district' => $this->dls_district,
            'village_en' => $this->village_en,
            'basin_en' => $this->basin_en,
            'neighborhood_en' => $this->neighborhood_en,
            'dls_district_en' => $this->dls_district_en,
            'plot_number' => $this->plot_number,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'is_featured' => $this->is_featured,
            'views_count' => $this->views_count,
            'property_type' => new PropertyTypeResource($this->whenLoaded('propertyType')),
            'governorate' => new GovernorateResource($this->whenLoaded('governorate')),
            'directorate' => new DirectorateResource($this->whenLoaded('directorate')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
