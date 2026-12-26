<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class Shipment extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = ['cod' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'return_fee' => 'decimal:2', 'weight' => 'decimal:2', 'scheduled_for' => 'date', 'money_at' => 'datetime'];

    public function deleter() { return $this->belongsTo(User::class, 'deleted_by'); }

    public function scopeOpen(Builder $q): Builder { return $q->whereNotIn('status_id', Status::LOCKED); }

    /** Open shipments older than the operating days of their governorate (calendar days). */
    public function scopeLate(Builder $q): Builder
    {
        $days = City::pluck('operating_days', 'name');
        $groups = [];
        foreach (Area::get(['id', 'governorate']) as $a) $groups[$days[$a->governorate] ?? City::DEFAULT_DAYS][] = $a->id;
        return $q->open()->where(function ($w) use ($groups) {
            $w->whereRaw('1 = 0');
            foreach ($groups as $d => $ids) {
                $w->orWhere(fn ($x) => $x->whereIn('area_id', $ids)->where('created_at', '<', now()->subDays($d)->startOfDay()));
            }
        });
    }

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
        match ($f['view'] ?? null) {
            'operating' => $q->open(),
            'scheduled' => $q->open()->whereIn('status_id', Status::SCHEDULED),
            'late' => $q->late(),
            default => null,
        };
        if (!empty($f['age']) && ctype_digit((string) $f['age'])) $q->where('created_at', '<', now()->subDays(min((int) $f['age'], 3650)));
        foreach (['status_id', 'shipper_id', 'courier_id', 'warehouse_id'] as $k) {
            if (!empty($f[$k])) $q->where($k, (int) $f[$k]);
        }
        foreach (['from' => '>=', 'to' => '<='] as $k => $op) {
            if (!empty($f[$k]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$k])) $q->whereDate('created_at', $op, $f[$k]);
        }
        return $q;
    }
}
