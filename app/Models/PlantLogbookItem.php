<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantLogbookItem extends Model
{
    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_CLEANING = 'cleaning';

    protected $fillable = [
        'logbook_type',
        'name',
        'frequency_type',
        'frequency_days',
        'frequency_label',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'frequency_days' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(PlantLogbookEntry::class, 'item_id');
    }
}
