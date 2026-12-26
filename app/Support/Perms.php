<?php

namespace App\Support;

class Perms
{
    /** All permission keys grouped by resource: ['shippers' => ['shippers.view','shippers.manage'], ...] */
    public static function all(): array
    {
        $out = ['shipments' => ['shipments.view', 'shipments.manage'], 'money' => ['money.view', 'money.manage']];
        foreach (config('deliveric.resources') as $k => $r) {
            $out[$k] = ["$k.view", "$k.manage"];
        }
        return $out;
    }
}
