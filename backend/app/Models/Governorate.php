<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Governorate extends Model
{
    use HasFactory;

    protected $fillable = ['name_ar', 'name_en'];

    public function directorates(): HasMany
    {
        return $this->hasMany(Directorate::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
