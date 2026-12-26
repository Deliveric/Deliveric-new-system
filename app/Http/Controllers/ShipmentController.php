<?php

namespace App\Http\Controllers;

use App\Models\{Area, Courier, Reason, Shipment, Shipper, Status, Warehouse};
use App\Services\{AreaSuggest, Excel, Money, Shipments};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Picqer\Barcode\BarcodeGeneratorSVG;

class ShipmentController extends Controller
{
    private const MAX_BULK = 500;

    public function __construct(private Shipments $shipments, private Excel $excel) {}

    private const VIEWS = ['operating' => 'Operating Shipments', 'scheduled' => 'Scheduled Shipments', 'late' => 'Shipments over Operating days'];

    public function index(Request $r)
    {
        // The work lists are this same screen with a fixed filter.
        $view = $r->route()->defaults['view'] ?? null;
        $f = ['view' => $view] + $r->query();
        $rows = Shipment::filter($f)->with(['shipper.area', 'area', 'status', 'courier', 'warehouse'])
            ->orderByDesc('id')->paginate(50)->withQueryString();
        return view('shipments.index', ['rows' => $rows, 'f' => $r->query(), 'view' => $view, 'title' => self::VIEWS[$view] ?? 'Shipments'] + $this->lists());
    }

    public function create()
    {
        return view('shipments.form', ['s' => new Shipment()] + $this->lists());
    }

    public function store(Request $r)
    {
        $s = $this->shipments->create($this->validated($r), $r->user());
        return redirect()->route('shipments.show', $s)->with('ok', "Shipment {$s->waybill} created.");
    }

    public function show(Shipment $shipment)
    {
        $shipment->load(['shipper', 'area', 'status', 'courier', 'warehouse',
            'logs.status', 'logs.user', 'logs.courier', 'logs.warehouse', 'logs.reason']);
        $next = Status::whereIn('id', $shipment->status->next_web)->orderBy('id')->get();
        return view('shipments.show', ['s' => $shipment, 'next' => $next] + $this->lists());
    }

    public function edit(Shipment $shipment)
    {
        abort_if($shipment->locked(), 403, 'This shipment is closed and can no longer be edited.');
        return view('shipments.form', ['s' => $shipment] + $this->lists());
    }

    public function update(Request $r, Shipment $shipment)
    {
        $this->shipments->update($shipment, $this->validated($r), $r->user());
        return redirect()->route('shipments.show', $shipment)->with('ok', 'Saved.');
    }

    public function invoices()
    {
        $rows = Shipment::whereNotNull('payment_report_id')->with(['shipper', 'status'])->orderByDesc('payment_report_id')->paginate(50);
        return view('shipments.money-list', ['rows' => $rows, 'title' => 'Shipments with invoices', 'late' => false, 'days' => null]);
    }

    public function delayed(Request $r)
    {
        $days = max(0, min(365, (int) $r->query('days', 2)));
        $rows = Shipment::whereNotNull('money_courier_id')->whereNull('collection_report_id')->where('collected', '>', 0)
            ->where('money_at', '<=', now()->subDays($days))->with(['shipper', 'status', 'courier'])->orderBy('money_at')->paginate(50)->withQueryString();
        return view('shipments.money-list', ['rows' => $rows, 'title' => 'Delayed collection shipments', 'late' => true, 'days' => $days]);
    }

    public function deleted()
    {
        $rows = Shipment::onlyTrashed()->with(['shipper', 'deleter'])->orderByDesc('deleted_at')->paginate(50);
        return view('shipments.deleted', compact('rows'));
    }

    public function areas(Request $r, AreaSuggest $finder)
    {
        $f = $r->query();
        $rows = Shipment::filter(['q' => $f['q'] ?? ''])->open()->with('area')
            ->when(!empty($f['area_id']), fn ($q) => $q->where('area_id', (int) $f['area_id']))
            ->orderByDesc('id')->limit(500)->get();
        $suggest = $finder->for($rows);
        if (!empty($f['suggested'])) $rows = $rows->filter(fn ($s) => isset($suggest[$s->id]));
        return view('shipments.fix-areas', compact('rows', 'suggest', 'f') + $this->lists());
    }

    public function saveAreas(Request $r)
    {
        $data = $r->validate(['mode' => 'required|in:target,suggested', 'ids' => 'required|array|max:' . self::MAX_BULK,
            'ids.*' => 'integer', 'target' => 'required_if:mode,target|nullable|exists:areas,id',
            'suggest' => 'array', 'suggest.*' => 'integer|exists:areas,id']);
        $done = 0;
        $rejected = [];
        foreach (Shipment::whereIn('id', $data['ids'])->get() as $s) {
            $area = $data['mode'] === 'target' ? $data['target'] : ($data['suggest'][$s->id] ?? null);
            if (!$area) continue;
            try {
                $this->shipments->moveArea($s, (int) $area, $r->user());
                $done++;
            } catch (ValidationException $e) {
                $rejected[] = $s->waybill . ': ' . collect($e->errors())->flatten()->first();
            }
        }
        return back()->with('ok', "$done shipment(s) updated.")->with('rejected', $rejected);
    }

    public function destroy(Request $r, Shipment $shipment)
    {
        if ($shipment->status_id !== Status::PICKUP_REQUEST) {
            return back()->withErrors(['delete' => 'Only a new pickup request can be deleted. Cancel it instead.']);
        }
        $this->shipments->delete($shipment, $r->user());
        return redirect()->route('shipments.index')->with('ok', 'Deleted.');
    }

    public function status(Request $r, Shipment $shipment)
    {
        $data = $r->validate($this->statusRules());
        if ($file = $r->file('photo')) {
            $data['photo'] = 'data:' . $file->getMimeType() . ';base64,' . base64_encode($file->get());
        }
        $this->shipments->changeStatus($shipment, Status::findOrFail($data['status_id']), $r->user(), array_filter($data, fn ($v) => $v !== null && $v !== ''));
        return back()->with('ok', 'Status updated.');
    }

    /** Change status / courier / warehouse, or print, for ticked rows and pasted waybills. */
    public function bulk(Request $r)
    {
        $action = $r->validate(['action' => 'required|in:status,courier,warehouse,print'])['action'];
        $ids = array_filter(array_map('intval', (array) $r->input('ids', [])));
        preg_match_all('/\d+/', (string) $r->input('waybills'), $m);
        $codes = array_values(array_unique(array_filter($m[0], fn ($c) => strlen($c) <= 18)));
        if (count($ids) + count($codes) > self::MAX_BULK) {
            return back()->withErrors(['bulk' => 'At most ' . self::MAX_BULK . ' shipments at a time.']);
        }
        $list = Shipment::whereIn('id', $ids)->orWhereIn('waybill', $codes)->orderBy('id')->get();
        $rejected = array_map(fn ($c) => "$c: not found", array_values(array_diff($codes, $list->pluck('waybill')->map(fn ($w) => (string) $w)->all())));
        if ($list->isEmpty()) return back()->withErrors(['bulk' => 'No shipments selected.'])->with('rejected', $rejected);
        if ($action === 'print') return $this->labels($list);
        abort_unless($r->user()->allowed('shipments.manage'), 403, 'You do not have permission for this.');

        if ($action === 'status') {
            $data = $r->validate($this->statusRules());
            $to = Status::findOrFail($data['status_id']);
            if (in_array($to->id, Money::ENTERED, true) && $list->count() > 1) {
                return back()->withErrors(['bulk' => "\"{$to->name}\" needs its own collected amount. Do these one at a time."]);
            }
        } else {
            $field = $action . '_id';
            $data = $r->validate([$field => "required|exists:{$action}s,id"]);
        }
        $done = 0;
        foreach ($list as $s) {
            try {
                $action === 'status'
                    ? $this->shipments->changeStatus($s, $to, $r->user(), array_filter($data, fn ($v) => $v !== null && $v !== ''))
                    : $this->shipments->assign($s, $field, (int) $data[$field], $r->user());
                $done++;
            } catch (ValidationException $e) {
                $rejected[] = $s->waybill . ': ' . collect($e->errors())->flatten()->first();
            }
        }
        return back()->with('ok', "$done shipment(s) updated.")->with('rejected', $rejected);
    }

    public function print(Shipment $shipment)
    {
        return $this->labels($shipment->newCollection([$shipment]));
    }

    private function labels($list)
    {
        $list->load(['shipper', 'area']);
        $gen = new BarcodeGeneratorSVG();
        $codes = $list->mapWithKeys(fn ($s) => [$s->id => preg_replace('/^.*?(?=<svg)/s', '',
            $gen->getBarcode((string) $s->waybill, $gen::TYPE_CODE_128, 2, 60))]);
        return view('shipments.labels', ['list' => $list, 'codes' => $codes]);
    }

    public function export(Request $r)
    {
        $path = tempnam(sys_get_temp_dir(), 'exp');
        $q = Shipment::filter($r->query())->with(['shipper', 'area', 'status', 'courier', 'warehouse']);
        $rows = (function () use ($q) {
            foreach ($q->lazyByIdDesc(500) as $s) {
                yield [(int) $s->waybill, $s->created_at->format('Y-m-d H:i'), $s->consignee_name, $s->address, $s->mobile,
                    $s->area->name, $s->area->city, (float) $s->cod, (float) $s->delivery_fee, $s->shipper->name,
                    $s->order_id, (float) $s->weight, $s->status->name, $s->courier?->name, $s->warehouse?->name];
            }
        })();
        $this->excel->write($path, ['Waybill', 'Creation date', 'Consignee', 'Address', 'Mobile', 'Area', 'City', 'COD', 'Delivery Cost',
            'Shipper', 'Order Id', 'Weight', 'Status', 'Courier', 'Warehouse'], $rows);
        return response()->download($path, 'shipments-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }

    public function importForm(Request $r)
    {
        return view('shipments.import', ['preview' => null, 'token' => null] + $this->lists());
    }

    public function template()
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $this->excel->write($path, Excel::IMPORT_COLUMNS, []);
        return response()->download($path, 'import-template.xlsx')->deleteFileAfterSend();
    }

    public function preview(Request $r)
    {
        $data = $r->validate(['file' => 'required|file|extensions:xlsx|max:2048', 'shipper_id' => 'nullable|exists:shippers,id']);
        try {
            $preview = $this->excel->parse($r->file('file')->getRealPath(), isset($data['shipper_id']) ? (int) $data['shipper_id'] : null);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['file' => 'Could not read this file. Save it as .xlsx and try again.']);
        }
        $token = (string) Str::uuid();
        Cache::put("import:{$r->user()->id}:$token", $preview['ready'], now()->addHour());
        return view('shipments.import', compact('preview', 'token') + $this->lists());
    }

    public function import(Request $r)
    {
        $token = $r->validate(['token' => 'required|uuid'])['token'];
        // pull() removes it, so a double click cannot import twice.
        $rows = Cache::pull("import:{$r->user()->id}:$token");
        if (!$rows) return redirect()->route('shipments.import')->withErrors(['file' => 'This preview expired. Upload the file again.']);
        DB::transaction(function () use ($rows, $r) {
            foreach ($rows as $row) $this->shipments->create($row, $r->user());
        });
        return redirect()->route('shipments.index')->with('ok', count($rows) . ' shipment(s) imported.');
    }

    private function statusRules(): array
    {
        return [
            'status_id' => 'required|exists:statuses,id', 'reason_id' => 'nullable|integer', 'collected' => 'nullable|numeric|min:0|max:9999999',
            'courier_id' => 'nullable|exists:couriers,id', 'warehouse_id' => 'nullable|exists:warehouses,id',
            'note' => 'nullable|string|max:500', 'scheduled_for' => 'nullable|date_format:Y-m-d|after_or_equal:today', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    private function validated(Request $r): array
    {
        $r->merge(['mobile' => $this->excel->mobile((string) $r->input('mobile')),
            'mobile2' => $this->excel->mobile((string) $r->input('mobile2')) ?: null]);
        return $r->validate([
            'shipper_id' => 'required|exists:shippers,id', 'consignee_name' => 'required|string|max:190',
            'mobile' => 'required|string|min:8|max:20', 'mobile2' => 'nullable|string|max:20',
            'address' => 'required|string|max:500', 'area_id' => 'required|exists:areas,id',
            'cod' => 'nullable|numeric|min:0|max:9999999', 'weight' => 'nullable|numeric|min:0|max:1000',
            'sender_name' => 'nullable|string|max:190', 'sender_phone' => 'nullable|string|max:40', 'sender_address' => 'nullable|string|max:255',
            'client_id' => 'nullable|string|max:100', 'email' => 'nullable|email|max:190', 'location' => 'nullable|string|max:255',
            'product_name' => 'nullable|string|max:190', 'service_type' => 'nullable|string|max:100', 'size' => 'nullable|string|max:100',
            'quantity' => 'nullable|integer|min:0|max:100000',
            'order_id' => 'nullable|string|max:190', 'description' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:1000',
        ]);
    }

    private function lists(): array
    {
        return [
            'statuses' => Status::orderBy('id')->get(),
            'reasons' => Reason::orderBy('group')->orderBy('id')->get(),
            'shippers' => Shipper::orderBy('name')->pluck('name', 'id'),
            'couriers' => Courier::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'warehouses' => Warehouse::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'areas' => Area::where('active', true)->orderBy('governorate')->orderBy('name')->get(),
        ];
    }
}
