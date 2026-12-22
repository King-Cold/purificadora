<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantLogbookMonthMeta extends Model
{
    protected $table = 'plant_logbook_month_meta';

    protected $fillable = [
        'year',
        'month',
        'logbook_type',
        'performer_name',
        'supervisor_name',
        'general_notes',
        'updated_by_user_id',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
