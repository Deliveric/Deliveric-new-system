<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['cod' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'return_fee' => 'decimal:2', 'weight' => 'decimal:2'];

    public function shipper() { return $this->belongsTo(Shipper::class); }
    public function area() { return $this->belongsTo(Area::class); }
    public function status() { return $this->belongsTo(Status::class); }
    public function courier() { return $this->belongsTo(Courier::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function logs() { return $this->hasMany(ShipmentLog::class)->orderByDesc('id'); }

    public function locked(): bool { return in_array($this->status_id, Status::LOCKED, true); }

    /** Shared by the list and the Excel export. */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $term = trim((string) ($f['q'] ?? ''));
        if ($term !== '') {
            $q->where(function ($w) use ($term) {
                if (ctype_digit($term) && strlen($term) <= 18) $w->orWhere('waybill', (int) $term);
                $w->orWhereLike('mobile', "%$term%")->orWhereLike('mobile2', "%$term%")
                  ->orWhereLike('order_id', "%$term%")->orWhereLike('consignee_name', "%$term%");
            });
        }
        foreach (['status_id', 'shipper_id', 'courier_id', 'warehouse_id'] as $k) {
            if (!empty($f[$k])) $q->where($k, (int) $f[$k]);
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (!empty($f[$k]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) $q->whereDate('created_at', $op, $f[$k]);
        }
        return $q;
    }
}
