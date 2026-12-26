<?php

namespace Tests\Feature;

use App\Models\{Courier, Role, Shipper, User};
use App\Services\{Excel, UserImport};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UserImportTest extends TestCase
{
    use RefreshDatabase;

    private function file(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'u') . '.xlsx';
        app(Excel::class)->write($path, UserImport::COLUMNS, [
            ['courier', 'Hassan', 1000000000.0, '', 'Reach', '111', 'Active'],
            ['shipper', 'Demo Store', '01100000000', 's@x.test', 'Reach', '222', 'Active'],
            ['manager', 'Sara', '', '', '', '333', 'Active'],
            ['pilot', 'X', '', '', '', '444', ''],
        ]);
        return new UploadedFile($path, 'u.xlsx', null, null, true);
    }

    public function test_import_creates_each_type_once_with_logins_off(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $this->get('/users/import')->assertOk();
        $this->post('/users/import', ['file' => $this->file()])->assertSessionHas('ok', '3 user(s) imported.');
        $this->assertSame('01000000000', Courier::first()->phone);
        $this->assertSame('Demo Store', Shipper::first()->name);
        $this->assertFalse(User::where('member_code', '333')->first()->active);
        $this->post('/users/import', ['file' => $this->file()])->assertSessionHas('ok', '0 user(s) imported.');
    }

    public function test_csv_is_accepted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $csv = UploadedFile::fake()->createWithContent('u.csv', "\u{FEFF}Type,Name,Mobile\ncourier,Ali,01200000000\n");
        $this->post('/users/import', ['file' => $csv])->assertSessionHas('ok', '1 user(s) imported.');
    }

    public function test_only_full_access_can_import(): void
    {
        $this->seed(DatabaseSeeder::class);
        $u = User::create(['name' => 'F', 'email' => 'f@x.test', 'password' => 'password123', 'role_id' => Role::where('name', 'Finance')->first()->id])->fresh();
        $this->actingAs($u)->get('/users/import')->assertForbidden();
    }
}
