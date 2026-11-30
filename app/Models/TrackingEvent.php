<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    public const TYPE_STATUS_UPDATE = 'STATUS_UPDATE';
    public const TYPE_EXCEPTION = 'EXCEPTION';
    public const TYPE_CHECKPOINT = 'CHECKPOINT';

    public const EVENT_TYPES = [
        self::TYPE_STATUS_UPDATE,
        self::TYPE_EXCEPTION,
        self::TYPE_CHECKPOINT,
    ];

    protected $fillable = [
        'shipment_id',
        'event_type',
        'status',
        'location_name',
        'location_id',
        'latitude',
        'longitude',
        'description',
        'occurred_at',
        'created_by',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'occurred_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
