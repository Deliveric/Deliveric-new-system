<?php

namespace Tests\Feature;

use App\Models\{Area, Courier, RateList, Role, Shipment, Shipper, Status, User};
use App\Services\{Excel, Shipments};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Shipper $shipper;
    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::first();
        $pl = RateList::where('type', 'price')->first();
        $pl->update(['default_amount' => 60, 'default_return_amount' => 20, 'included_kg' => 5, 'overweight_per_kg' => 10]);
        $this->shipper = Shipper::create(['name' => 'Demo Store', 'price_list_id' => $pl->id]);
        $this->area = Area::where('name', 'Giza')->first();
        $this->actingAs($this->admin);
    }

    private function data(array $over = []): array
    {
        return $over + ['shipper_id' => $this->shipper->id, 'area_id' => $this->area->id, 'consignee_name' => 'Ahmed',
            'mobile' => '01000000000', 'address' => '12 Sample St', 'cod' => 450, 'weight' => 1];
    }

    private function make(array $over = []): Shipment
    {
        return app(Shipments::class)->create($this->data($over), $this->admin);
    }

    public function test_statuses_only_point_to_existing_statuses(): void
    {
        $ids = Status::pluck('id')->all();
        $this->assertCount(42, $ids);
        foreach (Status::all() as $s) $this->assertSame([], array_values(array_diff([...$s->next_web, ...$s->next_app], $ids)));
    }

    public function test_create_saves_fee_and_waybill(): void
    {
        $this->post('/shipments', $this->data(['weight' => 6.5]))->assertRedirect();
        $s = Shipment::first();
        $this->assertSame(100000 + $s->id, (int) $s->waybill);
        $this->assertSame('80.00', $s->delivery_fee); // 60 + 2 extra kg
        RateList::where('type', 'price')->update(['default_amount' => 99]);
        $this->put("/shipments/{$s->id}", $this->data(['weight' => 6.5, 'consignee_name' => 'Mona']));
        $this->assertSame('80.00', $s->fresh()->delivery_fee);
    }

    public function test_only_allowed_moves_and_required_inputs(): void
    {
        $s = $this->make();
        $this->post("/shipments/{$s->id}/status", ['status_id' => 5])->assertSessionHasErrors('status');
        $this->post("/shipments/{$s->id}/status", ['status_id' => 2])->assertSessionHasNoErrors();
        $this->post("/shipments/{$s->id}/status", ['status_id' => 4])->assertSessionHasErrors('courier_id');
        $c = Courier::create(['name' => 'Hassan']);
        $this->post("/shipments/{$s->id}/status", ['status_id' => 4, 'courier_id' => $c->id])->assertSessionHasNoErrors();
        $this->post("/shipments/{$s->id}/status", ['status_id' => 13])->assertSessionHasErrors('reason_id');
        $this->post("/shipments/{$s->id}/status", ['status_id' => 13, 'reason_id' => 45])->assertSessionHasErrors('reason_id');
        $this->post("/shipments/{$s->id}/status", ['status_id' => 13, 'reason_id' => 13])->assertSessionHasNoErrors();
        $this->assertSame(13, $s->fresh()->status_id);
        $this->assertSame(4, $s->logs()->count());
        $this->delete("/shipments/{$s->id}")->assertSessionHasErrors('delete');
        $this->get("/shipments/{$s->id}")->assertOk()->assertSee('No Answer');
    }

    public function test_closed_shipment_is_locked(): void
    {
        $s = $this->make();
        $s->update(['status_id' => 5]);
        $this->get("/shipments/{$s->id}/edit")->assertForbidden();
        $this->put("/shipments/{$s->id}", $this->data(['cod' => 1]))->assertSessionHasErrors('status');
        $this->assertSame('450.00', $s->fresh()->cod);
    }

    public function test_bulk_reports_rejected_rows(): void
    {
        $a = $this->make();
        $b = $this->make();
        $b->update(['status_id' => 5]);
        $this->post('/shipments/bulk', ['action' => 'status', 'status_id' => 2, 'ids' => [$a->id], 'waybills' => "{$b->waybill}\n999999"])
            ->assertSessionHas('ok', '1 shipment(s) updated.');
        $this->assertCount(2, session('rejected'));
        $this->assertSame(2, $a->fresh()->status_id);
    }

    public function test_screens_filters_and_print(): void
    {
        $s = $this->make(['order_id' => 'ORD-77']);
        foreach (['/shipments', '/shipments/create', '/shipments/import', "/shipments/{$s->id}", "/shipments/{$s->id}/edit",
            '/shipments?q=ord-77&status_id=1&from=2020-01-01', "/shipments?q={$s->waybill}"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/shipments?q=ord-77')->assertSee((string) $s->waybill);
        $this->get("/shipments/{$s->id}/print")->assertOk()->assertSee('<svg', false)->assertSee((string) $s->waybill);
        $this->post('/shipments/bulk', ['action' => 'print', 'ids' => [$s->id]])->assertOk()->assertSee('<svg', false);
        $this->get('/shipments/export')->assertOk()->assertDownload();
        $this->get('/shipments/import/template')->assertOk()->assertDownload();
        $this->get('/r/roles/create')->assertSee('Shipments');
    }

    public function test_excel_import_preview_then_save_once(): void
    {
        $path = tempnam(sys_get_temp_dir(), 't') . '.xlsx';
        app(Excel::class)->write($path, Excel::IMPORT_COLUMNS, [
            ['Demo Store', 'Ahmed', 1000000000.0, '', 'Street 1', '', 'giza', 300, 'A1', 1, '=1+1', ''],
            ['', 'Mona', '01100000000', '', 'Street 2', '', 'Nowhere', 100, '', '', '', ''],
        ]);
        $res = $this->post('/shipments/import/preview', ['file' => new UploadedFile($path, 'o.xlsx', null, null, true)])
            ->assertOk()->assertSee('unknown area');
        $token = $res->viewData('token');
        $this->assertCount(1, $res->viewData('preview')['ready']);
        $this->post('/shipments/import', ['token' => $token])->assertRedirect('/shipments');
        $this->post('/shipments/import', ['token' => $token])->assertRedirect('/shipments/import');
        $this->assertSame(1, Shipment::count());
        $this->assertSame('01000000000', Shipment::first()->mobile);
        $this->assertSame('=1+1', Shipment::first()->description);
    }

    public function test_view_only_user_cannot_change(): void
    {
        $s = $this->make();
        $role = Role::where('name', 'Finance')->first();
        $u = User::create(['name' => 'F', 'email' => 'f@x.test', 'password' => 'password123', 'role_id' => $role->id])->fresh();
        $this->actingAs($u);
        $this->get('/shipments')->assertOk();
        $this->get('/shipments/create')->assertForbidden();
        $this->post("/shipments/{$s->id}/status", ['status_id' => 2])->assertForbidden();
        $this->post('/shipments/bulk', ['action' => 'status', 'status_id' => 2, 'ids' => [$s->id]])->assertForbidden();
        $this->post('/shipments/bulk', ['action' => 'print', 'ids' => [$s->id]])->assertOk();
    }
}
