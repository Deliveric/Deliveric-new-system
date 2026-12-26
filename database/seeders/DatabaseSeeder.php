<?php

namespace Database\Seeders;

use App\Models\{Area, RateList, Role, User, Warehouse};
use App\Support\Perms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $viewAll = collect(Perms::all())->map(fn ($p) => $p[0])->values()->all();
        $manage = fn (array $keys) => collect($keys)->flatMap(fn ($k) => ["$k.view", "$k.manage"])->all();

        $super = Role::updateOrCreate(['name' => 'Super Admin'], ['permissions' => ['*']]);
        Role::updateOrCreate(['name' => 'Operations'], ['permissions' => array_values(array_unique(array_merge(
            array_diff($viewAll, ['money.view']), $manage(['warehouses', 'couriers', 'areas', 'shipments'])
        )))]);
        Role::updateOrCreate(['name' => 'Finance'], ['permissions' => array_values(array_unique(array_merge(
            $viewAll, $manage(['price_lists', 'commission_lists', 'shippers', 'money'])
        )))]);
        Role::updateOrCreate(['name' => 'Customer Service'], ['permissions' => ['shipments.view', 'shipments.manage', 'shippers.view', 'couriers.view', 'areas.view', 'warehouses.view']]);

        $email = config('deliveric.admin.email');
        if (!User::where('email', $email)->exists()) {
            $pw = config('deliveric.admin.password') ?: Str::password(14, symbols: false);
            User::create(['name' => 'Admin', 'email' => $email, 'password' => $pw, 'role_id' => $super->id]);
            $this->command?->warn(config('deliveric.admin.password') ? "Admin created: $email" : "Admin created: $email / $pw   (change it after first login)");
        }

        foreach (['Maidan Lebanon', 'Reach', 'Rahala', 'Eagle', 'FLY', 'Qalyubia Branch', 'First', 'Reserve'] as $w) {
            Warehouse::firstOrCreate(['name' => $w]);
        }

        // Governorates as starter areas (replace/extend with the real area list later).
        $zones = ['Cairo' => 'Greater Cairo', 'Giza' => 'Greater Cairo', 'Qalyubia' => 'Greater Cairo', 'Alexandria' => 'Alexandria',
            'Beheira' => 'Delta', 'Gharbia' => 'Delta', 'Dakahlia' => 'Delta', 'Sharqia' => 'Delta', 'Monufia' => 'Delta', 'Kafr El Sheikh' => 'Delta', 'Damietta' => 'Delta',
            'Port Said' => 'Canal', 'Ismailia' => 'Canal', 'Suez' => 'Canal', 'North Sinai' => 'Sinai', 'South Sinai' => 'Sinai',
            'Fayoum' => 'Upper Egypt', 'Beni Suef' => 'Upper Egypt', 'Minya' => 'Upper Egypt', 'Assiut' => 'Upper Egypt', 'Sohag' => 'Upper Egypt',
            'Qena' => 'Upper Egypt', 'Luxor' => 'Upper Egypt', 'Aswan' => 'Upper Egypt', 'Red Sea' => 'Red Sea', 'New Valley' => 'Upper Egypt', 'Matrouh' => 'North Coast'];
        foreach ($zones as $g => $z) {
            \App\Models\City::firstOrCreate(['name' => $g]);
            Area::firstOrCreate(['governorate' => $g, 'name' => $g], ['city' => $g, 'zone' => $z]);
        }

        RateList::firstOrCreate(['type' => 'price', 'name' => 'Standard'], ['default_amount' => 0, 'default_return_amount' => 0]);
        RateList::firstOrCreate(['type' => 'commission', 'name' => 'Standard'], ['default_amount' => 0, 'default_return_amount' => 0]);
    }
}
