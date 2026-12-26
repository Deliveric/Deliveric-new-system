<?php

namespace App\Http\Controllers;

use App\Models\{CashEntry, Courier, MoneyReport, PaymentSheet, PaymentType, Shipment, Shipper, Warehouse};
use App\Services\{Excel, Money};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MoneyController extends Controller
{
    public function __construct(private Money $money) {}

    /** [from, to] of the filter, this month by default. */
    private function period(Request $r): array
    {
        $ok = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
        return [$ok($r->query('from')) ? $r->query('from') : now()->startOfMonth()->toDateString(),
            $ok($r->query('to')) ? $r->query('to') : now()->toDateString()];
    }

    public function balance(Request $r)
    {
        [$from, $to] = $this->period($r);
        $q = CashEntry::whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to);
        $in = (float) (clone $q)->where('direction', 'in')->sum('amount');
        $out = (float) (clone $q)->where('direction', 'out')->sum('amount');
        $balance = (float) CashEntry::where('direction', 'in')->sum('amount') - (float) CashEntry::where('direction', 'out')->sum('amount');
        $rows = $q->with(['warehouse', 'paymentType', 'creator'])->orderByDesc('entry_date')->orderByDesc('id')->paginate(50)->withQueryString();
        return view('money.balance', compact('rows', 'in', 'out', 'balance', 'from', 'to'));
    }

    public function addForm()
    {
        return view('money.add', ['warehouses' => Warehouse::orderBy('name')->pluck('name', 'id'),
            'types' => PaymentType::where('active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function add(Request $r)
    {
        $data = $r->validate(['entry_date' => 'required|date_format:Y-m-d|before_or_equal:today', 'direction' => 'required|in:in,out',
            'amount' => 'required|numeric|gt:0|max:99999999', 'category' => ['required', Rule::in(array_keys(CashEntry::MANUAL))],
            'note' => 'nullable|string|max:500', 'warehouse_id' => 'nullable|exists:warehouses,id', 'payment_type_id' => 'nullable|exists:payment_types,id']);
        CashEntry::create($data + ['created_by' => $r->user()->id]);
        return redirect()->route('money.balance')->with('ok', 'Recorded.');
    }

    public function removeEntry(Request $r, CashEntry $entry)
    {
        if ($entry->money_report_id) return back()->withErrors(['entry' => 'Cancel the report to remove this entry.']);
        $this->money->remove($entry, $r->user());
        return back()->with('ok', 'Deleted.');
    }

    public function deleted()
    {
        $rows = CashEntry::onlyTrashed()->with('deleter')->orderByDesc('deleted_at')->paginate(50);
        return view('money.deleted', compact('rows'));
    }

    public function reports(Request $r, string $type)
    {
        $rows = MoneyReport::where('type', $type)->with(['courier', 'shipper', 'paymentType'])->orderByDesc('id')->paginate(50);
        return view('money.reports', compact('rows', 'type'));
    }

    /** Pick a courier or shipper, then tick the shipments. */
    public function newReport(Request $r, string $type)
    {
        $id = (int) $r->query('party');
        $column = $type === 'collection' ? 'money_courier_id' : 'shipper_id';
        $waiting = Shipment::whereNotNull('money_at')->whereNull($type . '_report_id')->whereNotNull($column)->distinct()->pluck($column);
        $parties = ($type === 'collection' ? Courier::query() : Shipper::query())->whereIn('id', $waiting)->orderBy('name')->pluck('name', 'id');
        $rows = $id ? ($type === 'collection' ? $this->money->toCollect($id) : $this->money->toPay($id))->with(['area', 'status'])->orderBy('id')->limit(1000)->get() : collect();
        return view('money.new', compact('type', 'parties', 'rows', 'id'));
    }

    public function createReport(Request $r, string $type)
    {
        $data = $r->validate(['party' => 'required|integer', 'ids' => 'required|array|max:1000', 'ids.*' => 'integer']);
        $report = $type === 'collection'
            ? $this->money->collect(Courier::findOrFail($data['party']), $data['ids'], $r->boolean('keeps'), $r->user())
            : $this->money->pay(Shipper::findOrFail($data['party']), $data['ids'], $r->user());
        return redirect()->route('money.report', $report)->with('ok', 'Report created.');
    }

    public function report(MoneyReport $report)
    {
        $report->load(['courier', 'shipper', 'paymentType', 'creator']);
        return view('money.report', ['report' => $report, 'rows' => $report->shipments()->with(['area', 'status'])->orderBy('id')->get(),
            'types' => PaymentType::where('active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function export(Excel $excel, MoneyReport $report)
    {
        $path = tempnam(sys_get_temp_dir(), 'rep');
        $rows = $report->shipments()->with(['area', 'status'])->orderBy('id')->get()->map(fn ($s) => [
            (int) $s->waybill, $s->order_id, $s->consignee_name, $s->area->name, $s->status->name,
            (float) $s->collected, (float) $s->fee_charged, (float) $s->collected - (float) $s->fee_charged]);
        $excel->write($path, ['Waybill', 'Order Id', 'Consignee', 'Area', 'Status', 'Collected', 'Fee', 'Net'], $rows);
        return response()->download($path, "{$report->type}-report-{$report->id}.xlsx")->deleteFileAfterSend();
    }

    public function paid(Request $r, MoneyReport $report)
    {
        $type = $r->validate(['payment_type_id' => 'required|exists:payment_types,id'])['payment_type_id'];
        $this->money->markPaid($report, (int) $type, $r->user());
        return back()->with('ok', 'Marked as paid.');
    }

    public function cancel(Request $r, MoneyReport $report)
    {
        $type = $report->type;
        $this->money->cancel($report, $r->user());
        return redirect()->route('money.reports', $type)->with('ok', "Report #{$report->id} cancelled.");
    }

    public function sheets()
    {
        return view('money.sheets', [
            'sheets' => PaymentSheet::with('creator')->withCount('reports')->withSum('reports', 'amount')->orderByDesc('id')->paginate(30),
            'free' => MoneyReport::where('type', 'payment')->whereNull('payment_sheet_id')->with('shipper')->orderByDesc('id')->limit(500)->get()]);
    }

    public function makeSheet(Request $r)
    {
        $ids = $r->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        return redirect()->route('money.sheet', $this->money->sheet($ids, $r->user()))->with('ok', 'Sheet created.');
    }

    public function sheet(PaymentSheet $sheet)
    {
        return view('money.sheet', ['sheet' => $sheet, 'rows' => $sheet->reports()->with(['shipper', 'paymentType'])->orderBy('id')->get()]);
    }

    public function shippers(Request $r)
    {
        [$from, $to] = $this->period($r);
        $delivered = implode(',', Money::DELIVERED);
        $rows = Shipment::query()->whereNotNull('money_at')->whereDate('money_at', '>=', $from)->whereDate('money_at', '<=', $to)
            ->selectRaw("shipper_id, sum(case when money_status_id in ($delivered) then 1 else 0 end) as delivered,
                sum(case when money_status_id in ($delivered) then 0 else 1 end) as returned, sum(collected) as collected, sum(fee_charged) as fees,
                sum(case when payment_report_id is null then collected - fee_charged else 0 end) as unpaid")
            ->groupBy('shipper_id')->with('shipper')->get();
        return view('money.shippers', compact('rows', 'from', 'to'));
    }

    public function profit(Request $r)
    {
        [$from, $to] = $this->period($r);
        $s = Shipment::whereNotNull('money_at')->whereDate('money_at', '>=', $from)->whereDate('money_at', '<=', $to);
        $cash = fn (array $cats, string $dir) => (float) CashEntry::whereIn('category', $cats)->where('direction', $dir)
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('amount');
        $lines = [
            'Fees from shippers' => (float) (clone $s)->sum('fee_charged'),
            'Other income' => $cash(['income'], 'in'),
            'Courier commissions' => -(float) (clone $s)->sum('commission'),
            'Expenses and salaries' => -$cash(['expense', 'salary'], 'out'),
        ];
        $missing = (clone $s)->where('fee_missing', true)->count();
        return view('money.profit', compact('lines', 'missing', 'from', 'to'));
    }
}
