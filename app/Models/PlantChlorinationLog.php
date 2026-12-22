<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantChlorinationLog extends Model
{
    protected $fillable = [
        'log_date',
        'log_time',
        'initial_liters',
        'final_liters',
        'hypochlorite_ml',
        'chlorine_ppm',
        'notes',
        'recorded_by_user_id',
        'updated_by_user_id',
    ];

    protected $casts = [
        'log_date' => 'date',
        'initial_liters' => 'integer',
        'final_liters' => 'integer',
        'hypochlorite_ml' => 'decimal:2',
        'chlorine_ppm' => 'decimal:2',
    ];

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
