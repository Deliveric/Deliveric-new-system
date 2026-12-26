<?php

namespace Tests\Feature;

use App\Models\{Area, City, RateList, Reason, Role, Shipment, Shipper, Status, User};
use App\Services\Shipments;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTwoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Shipment $s;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->admin = User::first());
        $shipper = Shipper::create(['name' => 'Demo']);
        $this->s = app(Shipments::class)->create(['shipper_id' => $shipper->id, 'consignee_name' => 'A', 'mobile' => '01000000000',
            'address' => '5 Zamalek street', 'area_id' => Area::where('name', 'Giza')->first()->id], $this->admin);
    }

    public function test_work_lists_and_menu_pages_render(): void
    {
        foreach (['operating', 'scheduled', 'late', 'deleted', 'fix-areas'] as $p) $this->get("/shipments/$p")->assertOk();
        foreach (['/settings/statuses', '/settings/statuses/6', '/settings/key-words', '/r/cities', '/r/reasons', '/r/reasons/create', '/r/price_lists/create'] as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_late_follows_city_operating_days(): void
    {
        $this->assertSame(0, Shipment::late()->count());
        $this->travel(5)->days();
        $this->assertSame(1, Shipment::late()->count());
        City::where('name', 'Giza')->update(['operating_days' => 10]);
        $this->assertSame(0, Shipment::late()->count());
    }

    public function test_scheduling_needs_a_date(): void
    {
        $this->s->update(['status_id' => 4]);
        $url = "/shipments/{$this->s->id}/status";
        $reason = Reason::where('group', 'time_scheduled')->first()->id;
        $this->post($url, ['status_id' => 6, 'reason_id' => $reason])->assertSessionHasErrors('scheduled_for');
        $date = now()->addDays(2)->toDateString();
        $this->post($url, ['status_id' => 6, 'reason_id' => $reason, 'scheduled_for' => $date])->assertSessionHasNoErrors();
        $this->assertSame($date, $this->s->fresh()->scheduled_for->toDateString());
        $this->get('/shipments/scheduled')->assertSee($this->s->waybill);
    }

    public function test_delete_is_kept_with_who_did_it(): void
    {
        $this->delete("/shipments/{$this->s->id}")->assertRedirect();
        $this->assertSame(0, Shipment::count());
        $this->assertSame($this->admin->id, Shipment::withTrashed()->first()->deleted_by);
        $this->get('/shipments/deleted')->assertSee($this->s->waybill);
    }

    public function test_key_words_suggest_and_fix_the_area(): void
    {
        $cairo = Area::where('name', 'Cairo')->first();
        $this->put('/settings/key-words', ['keywords' => [$cairo->id => 'zamalek, maadi']])->assertSessionHas('ok');
        $this->get('/shipments/fix-areas?suggested=1')->assertSee('suggest[' . $this->s->id . ']', false);
        $this->post('/shipments/fix-areas', ['mode' => 'suggested', 'ids' => [$this->s->id], 'suggest' => [$this->s->id => $cairo->id]]);
        $this->assertSame($cairo->id, $this->s->fresh()->area_id);
    }

    public function test_status_rules_can_be_changed_and_block_a_role(): void
    {
        $role = Role::where('name', 'Customer Service')->first();
        $this->put('/settings/statuses/2', ['name' => 'Pickup Done', 'name_ar' => 'x', 'next_web' => [3], 'prevented_roles' => [$role->id]])->assertSessionHas('ok');
        $this->assertSame([3], Status::find(2)->next_web);
        $u = User::create(['name' => 'C', 'email' => 'c@x.test', 'password' => 'password123', 'role_id' => $role->id])->fresh();
        $this->actingAs($u)->post("/shipments/{$this->s->id}/status", ['status_id' => 2])->assertSessionHasErrors('status');
        $this->get('/settings/statuses')->assertForbidden();
    }

    public function test_price_per_status_and_new_reason(): void
    {
        $list = RateList::where('type', 'price')->first();
        $list->update(['default_amount' => 50]);
        $area = Area::first();
        $this->put("/r/price_lists/{$list->id}/rates", ['amount' => [$area->id => ''], 'refused_amount' => [$area->id => 20]]);
        $item = $list->items()->first();
        $this->assertEquals(50, $item->amount);
        $this->assertEquals(20, $item->refused_amount);
        $this->post('/r/reasons', ['group' => 'cancelled', 'name' => 'Test'])->assertSessionHasNoErrors();
        $this->assertSame(48, Reason::where('name', 'Test')->first()->id);
    }
}
