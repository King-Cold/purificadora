<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantLogbookEntry extends Model
{
    protected $fillable = [
        'item_id',
        'log_date',
        'performed_at',
        'is_completed',
        'notes',
        'recorded_by_user_id',
        'updated_by_user_id',
    ];

    protected $casts = [
        'log_date' => 'date',
        'is_completed' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(PlantLogbookItem::class, 'item_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
