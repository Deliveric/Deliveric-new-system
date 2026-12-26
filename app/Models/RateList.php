<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RateList extends Model
{
    protected $guarded = ['id'];

    public function items() { return $this->hasMany(RateListItem::class); }

    /** Amount for an area; falls back to the list default. Returns [amount, return_amount]. */
    public function rateFor(?int $areaId): array
    {
        $it = $areaId ? $this->items->firstWhere('area_id', $areaId) : null;
        return $it
            ? [(float) $it->amount, (float) $it->return_amount]
            : [(float) $this->default_amount, (float) $this->default_return_amount];
    }
}
