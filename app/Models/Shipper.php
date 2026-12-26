<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipper extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['active' => 'boolean'];

    public function priceList() { return $this->belongsTo(RateList::class, 'price_list_id'); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function area() { return $this->belongsTo(Area::class); }
}
