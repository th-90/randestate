<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Directorate extends Model
{
    use HasFactory;

    protected $fillable = ['governorate_id', 'name_ar', 'name_en'];

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
