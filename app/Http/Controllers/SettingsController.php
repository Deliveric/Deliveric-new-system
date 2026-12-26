<?php

namespace App\Http\Controllers;

use App\Models\{Area, Role, Status};
use Illuminate\Http\Request;

/** Status rules and the address words that identify each area. */
class SettingsController extends Controller
{
    public function statuses()
    {
        return view('settings.statuses', ['statuses' => Status::orderBy('id')->get()->keyBy('id')]);
    }

    public function status(Status $status)
    {
        return view('settings.status', ['s' => $status, 'statuses' => Status::orderBy('id')->get(), 'roles' => Role::orderBy('name')->get()]);
    }

    public function saveStatus(Request $r, Status $status)
    {
        $data = $r->validate([
            'name' => 'required|string|max:120', 'name_ar' => 'required|string|max:120',
            'next_web' => 'array', 'next_web.*' => 'integer|exists:statuses,id',
            'prevented_roles' => 'array', 'prevented_roles.*' => 'integer|exists:roles,id',
        ]);
        $status->update([
            'name' => $data['name'], 'name_ar' => $data['name_ar'],
            'next_web' => array_map('intval', array_values($data['next_web'] ?? [])),
            'prevented_roles' => array_map('intval', array_values($data['prevented_roles'] ?? [])),
        ]);
        return redirect()->route('statuses.index')->with('ok', 'Status saved.');
    }

    public function keywords()
    {
        return view('settings.keywords', ['areas' => Area::orderBy('governorate')->orderBy('name')->get()]);
    }

    public function saveKeywords(Request $r)
    {
        $words = $r->validate(['keywords' => 'array', 'keywords.*' => 'nullable|string|max:1000'])['keywords'] ?? [];
        foreach (Area::whereIn('id', array_keys($words))->get() as $a) {
            $a->update(['keywords' => trim((string) $words[$a->id]) ?: null]);
        }
        return back()->with('ok', 'Key words saved.');
    }
}
