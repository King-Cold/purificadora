<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfflineSyncOperation extends Model
{
    use HasFactory;

    public const ACTION_COLLECT_FIXED = 'collect_fixed';
    public const ACTION_DELIVER_FIXED = 'deliver_fixed';
    public const ACTION_DELIVER_EXCHANGE = 'deliver_exchange';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'operation_uuid',
        'driver_user_id',
        'action_type',
        'order_id',
        'payload',
        'status',
        'result_message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
