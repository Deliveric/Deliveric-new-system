<?php

namespace App\Http\Controllers;

use App\Models\{Area, RateList};
use Illuminate\Http\Request;

/** Per-area amounts for a price list or commission list. */
class RateItemsController extends Controller
{
    private function list(string $res, int $id): array
    {
        $d = config("deliveric.resources.$res");
        abort_unless($d && !empty($d['rate_items']), 404);
        return [$d, RateList::where($d['scope'])->findOrFail($id)];
    }

    public function edit(Request $r, string $res, int $id)
    {
        [$d, $list] = $this->list($res, $id);
        $items = $list->items()->get()->keyBy('area_id');
        $term = trim((string) $r->query('q'));
        $areas = Area::where('active', true)
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->whereLike('name', "%$term%")->orWhereLike('governorate', "%$term%")))
            ->orderBy('governorate')->orderBy('name')->get();
        return view('rates.edit', compact('d', 'res', 'list', 'items', 'areas', 'term'));
    }

    public function update(Request $r, string $res, int $id)
    {
        [, $list] = $this->list($res, $id);
        // amount = delivered, return_amount = returned to shipper, the rest per status.
        $cols = ['amount', 'return_amount', 'undelivered_amount', 'cancelled_amount', 'refused_amount', 'paid_return_amount'];
        $rules = [];
        foreach ($cols as $c) $rules += ["$c.*" => 'nullable|numeric|min:0', "bulk.$c" => 'nullable|numeric|min:0'];
        $r->validate($rules);
        $bulk = $r->boolean('apply_bulk') ? array_filter((array) $r->input('bulk', []), fn ($v) => $v !== null && $v !== '') : [];
        foreach (Area::whereIn('id', array_keys((array) $r->input('amount', [])))->pluck('id') as $aid) {
            $row = [];
            foreach ($cols as $c) {
                $v = $bulk[$c] ?? $r->input("$c.$aid");
                $row[$c] = $v === null || $v === '' ? null : (float) $v;
            }
            if (!array_filter($row, fn ($v) => $v !== null)) {
                $list->items()->where('area_id', $aid)->delete(); // blank = use list default
                continue;
            }
            // These two cannot be empty in a row, so a blank box takes the list default.
            $row['amount'] ??= (float) $list->default_amount;
            $row['return_amount'] ??= (float) $list->default_return_amount;
            $list->items()->updateOrCreate(['area_id' => $aid], $row);
        }
        return back()->with('ok', 'Prices saved.');
    }
}
