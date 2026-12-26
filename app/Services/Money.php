<?php

namespace App\Services;

use App\Models\{CashEntry, Courier, MoneyReport, PaymentSheet, RateList, Shipment, Shipper, Status, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Net to the shipper = amount collected - fee. A shipment is charged once, when it first
 * reaches an outcome below. Courier commission is worked out at the same moment.
 */
class Money
{
    public const DELIVERED = [5, 17, 18];
    public const ENTERED = [18, 20];          // the collected amount is typed in
    public const OUTCOMES = [5, 14, 17, 18, 20, 25];
    public const UNDELIVERED = 13;
    public const CANCELLED = 19;

    /** Called inside the status change, with the row locked and already moved to $to. */
    public function record(Shipment $s, int $to, mixed $amount): void
    {
        if (!in_array($to, self::OUTCOMES, true)) return;
        if ($s->money_at) {
            // Only a later delivery of something charged as a return changes the charge.
            if (!in_array($to, self::DELIVERED, true) || in_array($s->money_status_id, self::DELIVERED, true)) return;
            if ($s->collection_report_id || $s->payment_report_id) {
                $this->fail('status', 'This shipment is already in a money report. Cancel that report first.');
            }
        }

        $collected = 0.0;
        if ($to === 5 || $to === 17) $collected = (float) $s->cod;
        if (in_array($to, self::ENTERED, true)) {
            if ($amount === null || $amount === '') $this->fail('collected', 'Enter the amount collected.');
            $collected = (float) $amount;
            if ($to === 18 && $collected > (float) $s->cod) $this->fail('collected', 'A partial delivery cannot collect more than the COD.');
        }

        // Which price applies. A return to shipper uses the price of why it came back.
        $column = match ($to) { 20 => 'paid_return_amount', 25 => 'refused_amount', 14 => 'return_amount', default => 'amount' };
        if ($to === 14) {
            $why = $s->logs()->whereIn('status_id', [self::UNDELIVERED, self::CANCELLED])->value('status_id');
            if ($why === self::UNDELIVERED) $column = 'undelivered_amount';
            if ($why === self::CANCELLED) $column = 'cancelled_amount';
        }

        $list = $s->shipper->priceList ?? RateList::where('type', 'price')->where('name', 'Standard')->first();
        $over = $list ? max(0, (int) ceil((float) $s->weight - $list->included_kg)) * (float) $list->overweight_per_kg : 0;
        // Delivery and return prices were fixed when the shipment was created.
        $base = match ($column) {
            'amount' => (float) $s->delivery_fee - $over,
            'return_amount' => (float) $s->return_fee,
            default => $this->price($list, $s->area_id, $column),
        };
        $missing = $base === null || $base <= 0;
        $fee = $column === 'amount' ? (float) $s->delivery_fee : ($missing ? 0.0 : $base + $over);

        $courier = $s->courier_id ? Courier::with('commissionList')->find($s->courier_id) : null;
        $commission = $courier ? (float) $this->price(
            $courier->commissionList ?? RateList::where('type', 'commission')->where('name', 'Standard')->first(),
            $s->area_id, $column) : 0.0;

        $s->forceFill(['money_at' => now(), 'money_status_id' => $to, 'collected' => $collected, 'fee_charged' => $fee,
            'fee_missing' => $missing, 'commission' => $commission, 'money_courier_id' => $courier?->id])->save();
    }

    private function price(?RateList $list, int $areaId, string $column): ?float
    {
        if (!$list) return null;
        $default = ['amount' => 'default_amount', 'return_amount' => 'default_return_amount'][$column] ?? $column;
        $value = $list->items()->where('area_id', $areaId)->value($column) ?? $list->$default;
        return $value === null ? null : (float) $value;
    }

    /** Outcomes of one courier whose cash has not been handed in. */
    public function toCollect(int $courierId): Builder
    {
        return Shipment::whereNotNull('money_at')->where('money_courier_id', $courierId)->whereNull('collection_report_id');
    }

    /** Outcomes of one shipper not yet paid. Cash must be in from the courier first. */
    public function toPay(int $shipperId): Builder
    {
        return Shipment::whereNotNull('money_at')->where('shipper_id', $shipperId)->whereNull('payment_report_id')
            ->where(fn ($q) => $q->whereNotNull('collection_report_id')->orWhere('collected', 0)->orWhereNull('money_courier_id'));
    }

    public function collect(Courier $courier, array $ids, bool $keeps, User $user): MoneyReport
    {
        return DB::transaction(function () use ($courier, $ids, $keeps, $user) {
            $rows = $this->toCollect($courier->id)->whereIn('id', $ids)->lockForUpdate()->get();
            if ($rows->isEmpty()) $this->fail('ids', 'Tick at least one shipment.');
            $collected = round($rows->sum(fn ($s) => (float) $s->collected), 2);
            $commission = round($rows->sum(fn ($s) => (float) $s->commission), 2);
            $amount = round($collected - ($keeps ? $commission : 0), 2);
            $report = MoneyReport::create(['type' => 'collection', 'courier_id' => $courier->id, 'count' => $rows->count(),
                'collected' => $collected, 'fees' => round($rows->sum(fn ($s) => (float) $s->fee_charged), 2), 'commission' => $commission,
                'amount' => $amount, 'keeps_commission' => $keeps, 'paid_at' => now(), 'created_by' => $user->id]);
            Shipment::whereIn('id', $rows->pluck('id'))->update(['collection_report_id' => $report->id]);
            $this->entry($report, $amount >= 0 ? 'in' : 'out', abs($amount), $courier->warehouse_id, null, $user);
            return $report;
        });
    }

    public function pay(Shipper $shipper, array $ids, User $user): MoneyReport
    {
        return DB::transaction(function () use ($shipper, $ids, $user) {
            $rows = $this->toPay($shipper->id)->whereIn('id', $ids)->lockForUpdate()->get();
            if ($rows->isEmpty()) $this->fail('ids', 'Tick at least one shipment.');
            $collected = round($rows->sum(fn ($s) => (float) $s->collected), 2);
            $fees = round($rows->sum(fn ($s) => (float) $s->fee_charged), 2);
            $net = round($collected - $fees, 2);
            if ($net < 0) $this->fail('ids', 'The net is negative. Leave these until there is enough to deduct it from.');
            $report = MoneyReport::create(['type' => 'payment', 'shipper_id' => $shipper->id, 'count' => $rows->count(),
                'collected' => $collected, 'fees' => $fees, 'commission' => round($rows->sum(fn ($s) => (float) $s->commission), 2),
                'amount' => $net, 'created_by' => $user->id]);
            Shipment::whereIn('id', $rows->pluck('id'))->update(['payment_report_id' => $report->id]);
            return $report;
        });
    }

    public function markPaid(MoneyReport $report, int $typeId, User $user): void
    {
        DB::transaction(function () use ($report, $typeId, $user) {
            $r = MoneyReport::lockForUpdate()->findOrFail($report->id);
            if ($r->type !== 'payment' || $r->paid_at) $this->fail('report', 'This report is already paid.');
            $r->update(['paid_at' => now(), 'payment_type_id' => $typeId]);
            $this->entry($r, 'out', (float) $r->amount, $r->shipper->warehouse_id, $typeId, $user);
        });
    }

    public function cancel(MoneyReport $report, User $user): void
    {
        DB::transaction(function () use ($report, $user) {
            $r = MoneyReport::lockForUpdate()->findOrFail($report->id);
            if ($r->type === 'payment' && $r->paid_at && !$user->allowed('*')) {
                $this->fail('report', 'Only an administrator can cancel a paid report.');
            }
            if ($r->type === 'collection' && $r->shipments()->whereNotNull('payment_report_id')->exists()) {
                $this->fail('report', 'Some of these shipments are in a shipper payment. Cancel that first.');
            }
            $column = $r->type === 'collection' ? 'collection_report_id' : 'payment_report_id';
            Shipment::where($column, $r->id)->update([$column => null]);
            foreach (CashEntry::where('money_report_id', $r->id)->get() as $e) $this->remove($e, $user);
            $r->update(['deleted_by' => $user->id, 'payment_sheet_id' => null]);
            $r->delete();
        });
    }

    public function sheet(array $reportIds, User $user): PaymentSheet
    {
        return DB::transaction(function () use ($reportIds, $user) {
            $reports = MoneyReport::where('type', 'payment')->whereNull('payment_sheet_id')->whereIn('id', $reportIds)->lockForUpdate()->get();
            if ($reports->isEmpty()) $this->fail('ids', 'Tick at least one payment report.');
            $sheet = PaymentSheet::create(['created_by' => $user->id]);
            MoneyReport::whereIn('id', $reports->pluck('id'))->update(['payment_sheet_id' => $sheet->id]);
            return $sheet;
        });
    }

    public function remove(CashEntry $e, User $user): void
    {
        $e->update(['deleted_by' => $user->id]);
        $e->delete();
    }

    private function entry(MoneyReport $r, string $direction, float $amount, ?int $warehouse, ?int $type, User $user): void
    {
        if ($amount == 0.0) return;
        CashEntry::create(['entry_date' => today(), 'direction' => $direction, 'amount' => $amount, 'category' => $r->type,
            'note' => ucfirst($r->type) . " report #{$r->id}", 'warehouse_id' => $warehouse, 'payment_type_id' => $type,
            'money_report_id' => $r->id, 'created_by' => $user->id]);
    }

    private function fail(string $key, string $msg): never
    {
        throw ValidationException::withMessages([$key => $msg]);
    }
}
