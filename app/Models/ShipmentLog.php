<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentLog extends Model
{
    public const UPDATED_AT = null;
    protected $guarded = ['id'];

    public function status() { return $this->belongsTo(Status::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function courier() { return $this->belongsTo(Courier::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function reason() { return $this->belongsTo(Reason::class); }
}
