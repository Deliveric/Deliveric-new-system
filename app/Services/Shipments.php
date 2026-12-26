<?php

namespace App\Services;

use App\Models\{Area, RateList, Shipment, Shipper, Status, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change to a shipment goes through here so that it is checked and logged. */
class Shipments
{
    public const FIRST_WAYBILL = 100000;

    public function __construct(private Money $money) {}

    /** [delivery fee, return fee] from the shipper's price list, plus overweight. */
    public function fees(Shipper $shipper, int $areaId, float $weight): array
    {
        $list = $shipper->priceList ?? RateList::where('type', 'price')->where('name', 'Standard')->first();
        if (!$list) return [0.0, 0.0];
        [$fee, $return] = $list->rateFor($areaId);
        $extra = max(0, (int) ceil($weight - $list->included_kg)) * (float) $list->overweight_per_kg;
        return [$fee + $extra, $return];
    }

    public function create(array $data, ?User $user, int $statusId = Status::PICKUP_REQUEST): Shipment
    {
        return DB::transaction(function () use ($data, $user, $statusId) {
            $shipper = Shipper::findOrFail($data['shipper_id']);
            $data['weight'] = $data['weight'] ?? 1;
            $data['cod'] = $data['cod'] ?? 0;
            [$data['delivery_fee'], $data['return_fee']] = $this->fees($shipper, (int) $data['area_id'], (float) $data['weight']);
            $data['warehouse_id'] = $data['warehouse_id'] ?? $shipper->warehouse_id;
            $s = Shipment::create($data + ['status_id' => $statusId]);
            $s->update(['waybill' => self::FIRST_WAYBILL + $s->id]);
            $this->log($s, 'Created', null, $user);
            return $s;
        });
    }

    public function update(Shipment $s, array $data, ?User $user): void
    {
        if ($s->locked()) $this->fail('status', 'This shipment is closed and can no longer be edited.');
        DB::transaction(function () use ($s, $data, $user) {
            $data['weight'] = $data['weight'] ?? 1;
            $data['cod'] = $data['cod'] ?? 0;
            $s->fill($data);
            // Fees follow the price inputs only while still a pickup request.
            if ($s->status_id === Status::PICKUP_REQUEST && $s->isDirty(['shipper_id', 'area_id', 'weight'])) {
                [$s->delivery_fee, $s->return_fee] = $this->fees(Shipper::findOrFail($s->shipper_id), (int) $s->area_id, (float) $s->weight);
            }
            $changed = array_keys($s->getDirty());
            if (!$changed) return;
            $s->save();
            $this->log($s, 'Edited', $s->status_id, $user, ['note' => 'Changed: ' . implode(', ', $changed)]);
        });
    }

    /** $extra: courier_id, warehouse_id, reason_id, photo, note */
    public function changeStatus(Shipment $shipment, Status $to, ?User $user, array $extra = []): void
    {
        DB::transaction(function () use ($shipment, $to, $user, $extra) {
            // Lock the row so two people cannot move it at the same time.
            $s = Shipment::with('status')->lockForUpdate()->findOrFail($shipment->id);
            if (!in_array($to->id, $s->status->next_web, true)) {
                $this->fail('status', "Cannot move from \"{$s->status->name}\" to \"{$to->name}\".");
            }
            if ($to->reason_group) {
                $reason = $to->id && !empty($extra['reason_id'])
                    ? DB::table('reasons')->where('group', $to->reason_group)->where('id', (int) $extra['reason_id'])->exists()
                    : false;
                if (!$reason) $this->fail('reason_id', "Choose a reason for \"{$to->name}\".");
            } else {
                unset($extra['reason_id']);
            }
            $courier = $extra['courier_id'] ?? $s->courier_id;
            $warehouse = $extra['warehouse_id'] ?? $s->warehouse_id;
            if ($to->id === Status::OUT_FOR_DELIVERY && !$courier) $this->fail('courier_id', 'Choose a courier first.');
            if ($to->id === Status::WAREHOUSE_RECEIVED && !$warehouse) $this->fail('warehouse_id', 'Choose a warehouse first.');

            if ($user && !$user->allowed('*') && in_array($user->role_id, $to->prevented_roles ?? [])) {
                $this->fail('status', "Your role cannot set \"{$to->name}\".");
            }
            $date = in_array($to->id, Status::SCHEDULED, true) ? ($extra['scheduled_for'] ?? null) : null;
            if ($to->id === Status::TIME_SCHEDULED && !$date) $this->fail('scheduled_for', 'Choose the new delivery date.');

            $from = $s->status_id;
            $s->update(['status_id' => $to->id, 'courier_id' => $courier, 'warehouse_id' => $warehouse, 'scheduled_for' => $date]);
            if ($date) $extra['note'] = trim("For $date. " . ($extra['note'] ?? ''));
            $this->money->record($s, $to->id, $extra['collected'] ?? null);
            if ($s->money_at && $s->wasChanged('money_at')) {
                $extra['note'] = trim('Collected ' . number_format($s->collected, 2) . ', fee ' . number_format($s->fee_charged, 2) . '. ' . ($extra['note'] ?? ''));
            }
            $this->log($s, 'Status', $from, $user, $extra);
        });
    }

    /** Corrects the area. As with edits, fees follow only while still a pickup request. */
    public function moveArea(Shipment $s, int $areaId, ?User $user): void
    {
        $data = $s->only(['weight', 'cod']);
        $this->update($s, ['area_id' => $areaId] + $data, $user);
    }

    public function delete(Shipment $s, User $user): void
    {
        DB::transaction(function () use ($s, $user) {
            $this->log($s, 'Deleted', $s->status_id, $user);
            $s->update(['deleted_by' => $user->id]);
            $s->delete();
        });
    }

    public function assign(Shipment $s, string $field, int $id, ?User $user): void
    {
        if ($s->locked()) $this->fail($field, 'This shipment is closed.');
        DB::transaction(function () use ($s, $field, $id, $user) {
            $s->update([$field => $id]);
            $this->log($s, $field === 'courier_id' ? 'Courier assigned' : 'Warehouse changed', $s->status_id, $user);
        });
    }

    private function log(Shipment $s, string $action, ?int $from, ?User $user, array $extra = []): void
    {
        $s->logs()->create([
            'action' => $action, 'from_status_id' => $from, 'status_id' => $s->status_id, 'user_id' => $user?->id,
            'courier_id' => $s->courier_id, 'warehouse_id' => $s->warehouse_id,
            'reason_id' => $extra['reason_id'] ?? null, 'photo' => $extra['photo'] ?? null, 'note' => $extra['note'] ?? null,
        ]);
    }

    private function fail(string $key, string $msg): never
    {
        throw ValidationException::withMessages([$key => $msg]);
    }
}
