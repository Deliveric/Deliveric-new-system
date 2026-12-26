<?php

namespace App\Services;

use App\Models\Area;
use Illuminate\Support\Collection;

/** Finds the area whose key word appears in an address; the longest word wins. */
class AreaSuggest
{
    private array $words = [];

    public function __construct()
    {
        foreach (Area::where('active', true)->whereNotNull('keywords')->get() as $a) {
            foreach (preg_split('/[,،\n]+/u', $a->keywords) as $w) {
                if (mb_strlen($w = trim($w)) >= 3) $this->words[] = [$w, $a];
            }
        }
        usort($this->words, fn ($x, $y) => mb_strlen($y[0]) <=> mb_strlen($x[0]));
    }

    /** [shipment id => suggested area] for shipments whose area looks wrong. */
    public function for(Collection $shipments): array
    {
        $out = [];
        foreach ($shipments as $s) {
            foreach ($this->words as [$w, $area]) {
                if (mb_stripos($s->address, $w) === false) continue;
                if ($area->id !== $s->area_id) $out[$s->id] = $area;
                break;
            }
        }
        return $out;
    }
}
