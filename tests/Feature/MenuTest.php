<?php

namespace Tests\Feature;

use App\Models\{Role, User};
use App\Support\Menu;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_menu_link_opens_for_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::first();
        $this->actingAs($admin);
        foreach (Menu::for($admin) as $section) {
            foreach ($section['items'] as $i) $this->get($i['url'])->assertOk()->assertSee($i['title']);
        }
    }

    public function test_placeholders_are_hidden_from_other_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $role = Role::where('name', 'Customer Service')->first();
        $u = User::create(['name' => 'CS', 'email' => 'cs@x.test', 'password' => 'password123', 'role_id' => $role->id])->fresh();
        $this->actingAs($u);
        $this->get('/')->assertOk()->assertDontSee('WhatsApp')->assertDontSee('/soon/', false);
        $this->get('/soon/balance')->assertForbidden();
    }
}
