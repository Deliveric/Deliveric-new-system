<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reason extends Model
{
    public const GROUPS = ['undelivered' => 'Un-Delivered', 'cancelled' => 'Cancelled', 'time_scheduled' => 'Time Scheduled', 'refused' => 'Refused'];

    public $timestamps = false;
    public $incrementing = false; // ids are kept from the old system
    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Reason $r) { $r->id ??= (int) static::max('id') + 1; });
    }
}
