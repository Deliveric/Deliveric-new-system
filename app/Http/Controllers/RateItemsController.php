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
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('governorate', 'like', "%$term%")))
            ->orderBy('governorate')->orderBy('name')->get();
        return view('rates.edit', compact('d', 'res', 'list', 'items', 'areas', 'term'));
    }

    public function update(Request $r, string $res, int $id)
    {
        [, $list] = $this->list($res, $id);
        $r->validate(['amount.*' => 'nullable|numeric|min:0', 'return_amount.*' => 'nullable|numeric|min:0',
                      'bulk_amount' => 'nullable|numeric|min:0', 'bulk_return' => 'nullable|numeric|min:0']);
        $amount = (array) $r->input('amount', []);
        $ret = (array) $r->input('return_amount', []);
        $bulk = $r->filled('bulk_amount') || $r->filled('bulk_return');
        foreach (Area::whereIn('id', array_keys($amount))->pluck('id') as $aid) {
            $a = $amount[$aid] ?? null;
            $b = $ret[$aid] ?? null;
            if ($r->boolean('apply_bulk') && $bulk) {
                $a = $r->filled('bulk_amount') ? $r->input('bulk_amount') : $a;
                $b = $r->filled('bulk_return') ? $r->input('bulk_return') : $b;
            }
            if (($a === null || $a === '') && ($b === null || $b === '')) {
                $list->items()->where('area_id', $aid)->delete(); // blank = use list default
                continue;
            }
            $list->items()->updateOrCreate(['area_id' => $aid], ['amount' => (float) $a, 'return_amount' => (float) $b]);
        }
        return back()->with('ok', 'Prices saved.');
    }
}
