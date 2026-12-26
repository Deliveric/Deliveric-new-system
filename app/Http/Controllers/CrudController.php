<?php

namespace App\Http\Controllers;

use App\Support\Perms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrudController extends Controller
{
    private function def(string $res): array
    {
        $d = config("deliveric.resources.$res");
        abort_unless($d, 404);
        $d['key'] = $res;
        // normalise fields: [name, type, ...opts] -> assoc
        $d['fields'] = array_map(function ($f) {
            $o = array_slice($f, 2, null, true);
            $o['name'] = $f[0];
            $o['type'] = $f[1];
            $o['label'] ??= ucfirst(str_replace('_', ' ', preg_replace('/_id$/', '', $f[0])));
            return $o;
        }, $d['fields']);
        return $d;
    }

    private function query(array $d)
    {
        $q = ($d['model'])::query();
        if (!empty($d['scope'])) $q->where($d['scope']);
        if (!empty($d['with'])) $q->with($d['with']);
        return $q;
    }

    public function index(Request $r, string $res)
    {
        $d = $this->def($res);
        $q = $this->query($d)->orderByDesc('id');
        if ($term = trim((string) $r->query('q'))) {
            $cols = $d['search'] ?? ['name'];
            $q->where(function ($w) use ($cols, $term) {
                foreach ($cols as $c) $w->orWhereLike($c, "%$term%");
            });
        }
        return view('crud.index', ['d' => $d, 'rows' => $q->paginate(30)->withQueryString(), 'term' => $term ?? '']);
    }

    public function create(string $res)
    {
        $d = $this->def($res);
        return view('crud.form', ['d' => $d, 'row' => new ($d['model'])(), 'options' => $this->options($d), 'perms' => Perms::all()]);
    }

    public function edit(string $res, int $id)
    {
        $d = $this->def($res);
        $row = $this->query($d)->findOrFail($id);
        return view('crud.form', ['d' => $d, 'row' => $row, 'options' => $this->options($d), 'perms' => Perms::all()]);
    }

    public function store(Request $r, string $res)
    {
        $d = $this->def($res);
        $row = new ($d['model'])();
        $this->fill($r, $d, $row, true);
        return $this->afterSave($d, $row, 'created');
    }

    public function update(Request $r, string $res, int $id)
    {
        $d = $this->def($res);
        $row = $this->query($d)->findOrFail($id);
        $this->fill($r, $d, $row, false);
        return $this->afterSave($d, $row, 'saved');
    }

    public function destroy(Request $r, string $res, int $id)
    {
        $d = $this->def($res);
        $row = $this->query($d)->findOrFail($id);
        if ($res === 'users' && $row->id === $r->user()->id) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        if ($res === 'roles' && $row->users()->exists()) {
            return back()->withErrors(['delete' => 'This role still has users. Move them first.']);
        }
        if ($res === 'reasons' && \Illuminate\Support\Facades\DB::table('shipment_logs')->where('reason_id', $row->id)->exists()) {
            return back()->withErrors(['delete' => 'This reason is in shipment history and cannot be deleted.']);
        }
        try {
            $row->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors(['delete' => 'Cannot delete: it is used by other records. Disable it instead.']);
        }
        return redirect()->route('crud.index', $res)->with('ok', 'Deleted.');
    }

    private function fill(Request $r, array $d, $row, bool $creating): void
    {
        $rules = [];
        foreach ($d['fields'] as $f) {
            $rule = $f['rules'] ?? 'nullable';
            if ($f['type'] === 'checkbox') continue;
            if ($f['type'] === 'password') {
                $rule = ($creating ? 'required|' : 'nullable|') . $rule;
            }
            $rules[$f['name']] = explode('|', $rule);
            if (!empty($f['unique'])) {
                $u = Rule::unique((new ($d['model']))->getTable(), $f['name']);
                if (!$creating) $u->ignore($row->id);
                if (!empty($d['scope'])) foreach ($d['scope'] as $k => $v) $u->where($k, $v);
                $rules[$f['name']][] = $u;
            }
        }
        $data = $r->validate($rules);
        foreach ($d['fields'] as $f) {
            $n = $f['name'];
            if ($f['type'] === 'checkbox') $data[$n] = $r->boolean($n);
            elseif ($f['type'] === 'password' && empty($data[$n])) unset($data[$n]);
            elseif ($f['type'] === 'permissions') {
                $valid = collect(Perms::all())->flatten()->all();
                $data[$n] = in_array('*', (array) $r->input($n), true)
                    ? ['*']
                    : array_values(array_intersect((array) $r->input($n, []), $valid));
            } elseif (($data[$n] ?? null) === null && !in_array($f['type'], ['number'])) {
                $data[$n] = null;
            }
        }
        if (!empty($d['scope'])) $data += $d['scope'];
        $row->fill($data)->save();
    }

    private function afterSave(array $d, $row, string $msg)
    {
        if (!empty($d['rate_items'])) {
            return redirect()->route('rates.edit', [$d['key'], $row->id])->with('ok', "Saved. Now set the prices per area.");
        }
        return redirect()->route('crud.index', $d['key'])->with('ok', ucfirst($msg) . '.');
    }

    private function options(array $d): array
    {
        $out = [];
        foreach ($d['fields'] as $f) {
            if ($f['type'] !== 'select') continue;
            if (isset($f['options'])) { $out[$f['name']] = $f['options']; continue; }
            [$cls, $col, $scope] = $f['model'] + [2 => null];
            $q = $cls::query()->orderBy($col);
            if ($scope) $q->where($scope);
            $out[$f['name']] = $q->pluck($col, 'id')->all();
        }
        return $out;
    }
}
