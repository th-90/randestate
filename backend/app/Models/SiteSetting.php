<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = ['setting_key', 'setting_value'];

    /**
     * Site settings are read on nearly every request by the header and footer,
     * so key them by setting_key rather than id.
     */
    public function getRouteKeyName(): string
    {
        return 'setting_key';
    }
}
