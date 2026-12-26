<?php

namespace Tests\Feature;

use App\Models\{Area, RateList, Role, Shipper, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(DatabaseSeeder::class);
        return User::where('email', 'admin@deliveric.local')->first();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/r/shippers')->assertRedirect('/login');
    }

    public function test_login_and_logout(): void
    {
        $u = $this->admin();
        $u->update(['password' => 'secret-pass-1']);
        $this->post('/login', ['email' => $u->email, 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'secret-pass-1'])->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_disabled_user_cannot_login(): void
    {
        $u = $this->admin();
        $u->update(['password' => 'secret-pass-1', 'active' => false]);
        $this->post('/login', ['email' => $u->email, 'password' => 'secret-pass-1'])->assertSessionHasErrors('email');
    }

    public function test_every_screen_renders_for_admin(): void
    {
        $this->actingAs($this->admin());
        $this->get('/')->assertOk();
        foreach (array_keys(config('deliveric.resources')) as $k) {
            $this->get("/r/$k")->assertOk();
            $this->get("/r/$k/create")->assertOk();
        }
    }

    public function test_create_shipper_with_price_list_and_edit(): void
    {
        $this->actingAs($this->admin());
        $pl = RateList::where('type', 'price')->first();
        $this->post('/r/shippers', ['name' => 'Acme', 'price_list_id' => $pl->id, 'active' => 1])->assertRedirect('/r/shippers');
        $s = Shipper::where('name', 'Acme')->first();
        $this->assertSame($pl->id, $s->price_list_id);
        $this->post('/r/shippers', ['name' => 'Acme'])->assertSessionHasErrors('name'); // unique
        $this->put("/r/shippers/{$s->id}", ['name' => 'Acme 2'])->assertRedirect('/r/shippers');
        $this->assertFalse($s->fresh()->active); // unchecked box = off
        $this->get('/r/shippers?q=Acme')->assertSee('Acme 2');
    }

    public function test_price_list_rates_and_fallback(): void
    {
        $this->actingAs($this->admin());
        $this->post('/r/price_lists', ['name' => 'Gold', 'default_amount' => 60, 'default_return_amount' => 20, 'included_kg' => 5, 'overweight_per_kg' => 5])
            ->assertRedirect();
        $pl = RateList::where('name', 'Gold')->first();
        $this->assertSame('price', $pl->type);
        $cairo = Area::where('name', 'Cairo')->first();
        $giza = Area::where('name', 'Giza')->first();
        $this->put("/r/price_lists/{$pl->id}/rates", [
            'amount' => [$cairo->id => 45, $giza->id => ''], 'return_amount' => [$cairo->id => 15, $giza->id => ''],
        ])->assertSessionHas('ok');
        $pl->load('items');
        $this->assertSame([45.0, 15.0], $pl->rateFor($cairo->id));
        $this->assertSame([60.0, 20.0], $pl->rateFor($giza->id)); // blank -> list default
        $this->assertSame([60.0, 20.0], $pl->rateFor(null));
        // bulk apply
        $this->put("/r/price_lists/{$pl->id}/rates", ['amount' => [$giza->id => ''], 'return_amount' => [$giza->id => ''],
            'bulk' => ['amount' => 70, 'return_amount' => 25], 'apply_bulk' => 1]);
        $this->assertSame([70.0, 25.0], $pl->fresh()->load('items')->rateFor($giza->id));
    }

    public function test_commission_lists_are_separate_from_price_lists(): void
    {
        $this->actingAs($this->admin());
        $this->get('/r/commission_lists')->assertOk()->assertSee('Standard');
        $this->get('/r/price_lists')->assertOk();
        $c = RateList::where('type', 'commission')->first();
        $this->get("/r/price_lists/{$c->id}/rates")->assertNotFound(); // wrong type
        $this->get("/r/commission_lists/{$c->id}/rates")->assertOk();
    }

    public function test_permissions_are_enforced(): void
    {
        $this->admin();
        $cs = Role::where('name', 'Customer Service')->first();
        $u = User::create(['name' => 'CS', 'email' => 'cs@x.test', 'password' => 'password123', 'role_id' => $cs->id])->fresh();
        $this->actingAs($u);
        $this->get('/r/shippers')->assertOk();            // view allowed
        $this->get('/r/shippers/create')->assertForbidden(); // manage denied
        $this->post('/r/shippers', ['name' => 'X'])->assertForbidden();
        $this->get('/r/users')->assertForbidden();
        $this->get('/r/nonsense')->assertNotFound();
    }

    public function test_role_permissions_saved_and_filtered(): void
    {
        $this->actingAs($this->admin());
        $this->post('/r/roles', ['name' => 'Tester', 'permissions' => ['shippers.view', 'bogus.perm']]);
        $this->assertSame(['shippers.view'], Role::where('name', 'Tester')->first()->permissions);
    }

    public function test_user_password_hashed_and_kept_on_blank_update(): void
    {
        $this->actingAs($this->admin());
        $role = Role::first();
        $this->post('/r/users', ['name' => 'N', 'email' => 'n@x.test', 'password' => 'longpassword', 'role_id' => $role->id, 'active' => 1]);
        $u = User::where('email', 'n@x.test')->first();
        $hash = $u->password;
        $this->assertNotSame('longpassword', $hash);
        $this->put("/r/users/{$u->id}", ['name' => 'N2', 'email' => 'n@x.test', 'password' => '', 'role_id' => $role->id, 'active' => 1]);
        $this->assertSame($hash, $u->fresh()->password);
        $this->assertSame('N2', $u->fresh()->name);
    }

    public function test_cannot_delete_self_or_role_in_use(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->delete("/r/users/{$admin->id}")->assertSessionHasErrors('delete');
        $this->delete("/r/roles/{$admin->role_id}")->assertSessionHasErrors('delete');
    }
}
