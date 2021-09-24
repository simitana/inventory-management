<?php

declare(strict_types=1);

namespace Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class StoredEvent extends Model
{
    public $timestamps = false;

    protected $table = 'events';

    protected $primaryKey = 'sequence';

    protected $fillable = [
        'id',
        'aggregate_id',
        'event_type',
        'payload',
        'occurred_at',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'occurred_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];
}
