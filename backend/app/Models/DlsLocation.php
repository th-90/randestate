<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of the DLS cadastral registry (tablecodingvillages.xlsx):
 * governorate → district → village → basin → quarter/neighborhood table,
 * each with its DLS code. Static reference data imported by dls:import.
 */
class DlsLocation extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'governorate_id', 'dls_governorate', 'district',
        'village', 'village_code',
        'basin', 'basin_number',
        'neighborhood', 'neighborhood_number',
    ];

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }
}
