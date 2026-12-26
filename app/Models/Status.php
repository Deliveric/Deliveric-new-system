<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    public const PICKUP_REQUEST = 1;
    public const WAREHOUSE_RECEIVED = 3;
    public const OUT_FOR_DELIVERY = 4;
    public const TIME_SCHEDULED = 6;
    public const SCHEDULED = [6, 136];
    /** Money is decided on these, so the shipment's data is locked. */
    public const LOCKED = [5, 14, 17, 18, 20, 25];

    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['next_web' => 'array', 'next_app' => 'array', 'prevented_roles' => 'array'];
}
