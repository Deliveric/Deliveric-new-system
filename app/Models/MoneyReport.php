<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class MoneyReport extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['paid_at' => 'datetime', 'keeps_commission' => 'boolean'];

    public function courier() { return $this->belongsTo(Courier::class); }
    public function shipper() { return $this->belongsTo(Shipper::class); }
    public function paymentType() { return $this->belongsTo(PaymentType::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function shipments() { return $this->hasMany(Shipment::class, $this->type === 'collection' ? 'collection_report_id' : 'payment_report_id'); }
    public function party(): ?string { return $this->type === 'collection' ? $this->courier?->name : $this->shipper?->name; }
}
