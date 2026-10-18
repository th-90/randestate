<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyRequest extends Model
{
    use HasFactory;

    protected $table = 'property_requests';

    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'property_type_id',
        'location', 'governorate_id', 'dls_district', 'village', 'village_code',
        'basin', 'basin_number', 'min_price', 'max_price', 'min_size',
        'max_size', 'message',
    ];

    protected function casts(): array
    {
        return [
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
        ];
    }

    public function propertyType(): BelongsTo
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
