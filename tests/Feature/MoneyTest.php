<?php

namespace Tests\Feature;

use App\Models\{Area, CashEntry, Courier, MoneyReport, PaymentType, RateList, Reason, Role, Shipment, Shipper, User};
use App\Services\Shipments;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Shipper $shipper;
    private Courier $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->admin = User::first());
        RateList::where('type', 'price')->first()->update(['default_amount' => 60, 'default_return_amount' => 30,
            'refused_amount' => 25, 'paid_return_amount' => 40, 'undelivered_amount' => 15]);
        RateList::where('type', 'commission')->first()->update(['default_amount' => 10, 'refused_amount' => 5]);
        $this->shipper = Shipper::create(['name' => 'Demo']);
        $this->courier = Courier::create(['name' => 'C']);
    }

    private function out(float $cod = 500): Shipment
    {
        $s = app(Shipments::class)->create(['shipper_id' => $this->shipper->id, 'consignee_name' => 'A', 'mobile' => '01000000000',
            'address' => 'x', 'area_id' => Area::first()->id, 'cod' => $cod], $this->admin);
        $s->update(['status_id' => 4, 'courier_id' => $this->courier->id]);
        return $s;
    }

    private function move(Shipment $s, int $to, array $extra = [])
    {
        return $this->post("/shipments/{$s->id}/status", ['status_id' => $to] + $extra);
    }

    public function test_each_outcome_sets_collected_and_fee(): void
    {
        $refused = Reason::where('group', 'refused')->first()->id;
        foreach ([[5, [], 500, 60], [18, ['collected' => 200], 200, 60], [20, ['collected' => 40], 40, 40], [25, ['reason_id' => $refused], 0, 25]] as [$to, $extra, $got, $fee]) {
            $this->move($s = $this->out(), $to, $extra)->assertSessionHasNoErrors();
            $s->refresh();
            $this->assertEquals([$got, $fee], [(float) $s->collected, (float) $s->fee_charged], "status $to");
        }
    }

    public function test_partial_needs_an_amount_within_cod_and_nothing_changes(): void
    {
        $s = $this->out();
        $this->move($s, 18)->assertSessionHasErrors('collected');
        $this->move($s, 18, ['collected' => 900])->assertSessionHasErrors('collected');
        $this->assertSame(4, $s->fresh()->status_id);
    }

    public function test_return_after_undelivered_uses_that_price_and_charges_once(): void
    {
        $s = $this->out();
        $this->move($s, 13, ['reason_id' => Reason::where('group', 'undelivered')->first()->id])->assertSessionHasNoErrors();
        $this->move($s, 27)->assertSessionHasNoErrors();
        $this->move($s, 14)->assertSessionHasNoErrors();
        $this->assertEquals(15, $s->fresh()->fee_charged);

        $r = $this->out();
        $this->move($r, 25, ['reason_id' => Reason::where('group', 'refused')->first()->id]);
        foreach ([7, 27, 14] as $to) $this->move($r, $to)->assertSessionHasNoErrors();
        $this->assertEquals(25, $r->fresh()->fee_charged);
    }

    public function test_collect_then_pay_then_cancel(): void
    {
        $this->move($a = $this->out(), 5);
        $this->move($b = $this->out(), 25, ['reason_id' => Reason::where('group', 'refused')->first()->id]);
        $ids = [$a->id, $b->id];

        $this->post('/money/collection-reports', ['party' => $this->courier->id, 'ids' => $ids])->assertSessionHasNoErrors();
        $c = MoneyReport::where('type', 'collection')->first();
        $this->assertEquals([500, 15], [(float) $c->amount, (float) $c->commission]);

        $this->post('/money/payment-reports', ['party' => $this->shipper->id, 'ids' => $ids])->assertSessionHasNoErrors();
        $p = MoneyReport::where('type', 'payment')->first();
        $this->assertEquals(415, $p->amount); // 500 - 60 - 25

        $this->delete("/money/reports/{$c->id}")->assertSessionHasErrors('report');
        $type = PaymentType::first()->id;
        $this->post("/money/reports/{$p->id}/paid", ['payment_type_id' => $type])->assertSessionHasNoErrors();
        $this->post("/money/reports/{$p->id}/paid", ['payment_type_id' => $type])->assertSessionHasErrors('report');
        $this->assertEquals(2, CashEntry::count());

        $this->post('/money/sheets', ['ids' => [$p->id]])->assertSessionHasNoErrors();
        foreach (['/money/balance', '/money/payment-reports', '/money/collection-reports', "/money/reports/{$p->id}", "/money/reports/{$p->id}/export",
            '/money/sheets', '/money/sheets/1', '/money/shippers', '/money/profit', '/money/deleted', '/money/add', '/money/payment-reports/new',
            "/money/collection-reports/new?party={$this->courier->id}", '/shipments/invoices', '/shipments/delayed-collection', '/shipments', '/r/payment_types'] as $u) {
            $this->get($u)->assertOk();
        }

        $this->delete("/money/reports/{$p->id}")->assertSessionHasNoErrors();
        $this->delete("/money/reports/{$c->id}")->assertSessionHasNoErrors();
        $this->assertEquals(0, CashEntry::count());
        $this->assertNull($a->fresh()->collection_report_id);
    }

    public function test_negative_net_waits_and_cash_must_be_in_first(): void
    {
        $this->move($a = $this->out(), 5);
        $this->post('/money/payment-reports', ['party' => $this->shipper->id, 'ids' => [$a->id]])->assertSessionHasErrors('ids');
        $this->move($b = $this->out(), 25, ['reason_id' => Reason::where('group', 'refused')->first()->id]);
        $this->post('/money/payment-reports', ['party' => $this->shipper->id, 'ids' => [$b->id]])->assertSessionHasErrors('ids');
        $this->assertSame(0, MoneyReport::count());
    }

    public function test_money_needs_permission(): void
    {
        $u = User::create(['name' => 'O', 'email' => 'o@x.test', 'password' => 'password123', 'role_id' => Role::where('name', 'Operations')->first()->id])->fresh();
        $this->actingAs($u)->get('/money/balance')->assertForbidden();
    }
}
