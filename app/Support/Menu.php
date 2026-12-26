<?php

namespace App\Support;

use App\Models\User;

/** config/menu.php filtered to what this user may open, with URLs filled in. */
class Menu
{
    public static function for(User $user): array
    {
        $out = [];
        foreach (config('menu') as $key => $section) {
            $items = [];
            foreach ($section['items'] as $i) {
                if (isset($i['crud'])) {
                    $k = $i['crud'];
                    if (!$user->allowed("$k.view")) continue;
                    $items[] = ['title' => $i['title'] ?? config("deliveric.resources.$k.title"), 'url' => route('crud.index', $k),
                        'on' => request()->is("r/$k", "r/$k/*"), 'soon' => false];
                } elseif (isset($i['route'])) {
                    if (!$user->allowed($i['perm'])) continue;
                    $items[] = ['title' => $i['title'], 'url' => route($i['route'], $i['params'] ?? []), 'soon' => false,
                        'on' => (request()->routeIs($i['route']) && (!isset($i['params']) || request()->route('type') === $i['params']))
                            || ($i['route'] === 'statuses.index' && request()->routeIs('statuses.edit'))
                            || ($i['route'] === 'shipments.index' && request()->routeIs('shipments.show', 'shipments.edit'))];
                } else {
                    if (!$user->allowed('*')) continue;
                    $items[] = ['title' => $i['title'], 'url' => route('soon', $i['slug']), 'soon' => true,
                        'on' => request()->is("soon/{$i['slug']}")];
                }
            }
            if ($items) {
                $out[$key] = ['title' => $section['title'], 'url' => $items[0]['url'], 'items' => $items,
                    'on' => (bool) array_filter($items, fn ($i) => $i['on'])];
            }
        }
        return $out;
    }
}
