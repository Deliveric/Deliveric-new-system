<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['active' => 'boolean'];

    public function commissionList() { return $this->belongsTo(RateList::class, 'commission_list_id'); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
}
