<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Seeds roles, warehouses and the first admin once, on an empty database only,
// so later deploys never overwrite edited roles or lists.
Artisan::command('deliveric:setup', function () {
    if (\App\Models\User::exists()) return;
    if (app()->isProduction() && !config('deliveric.admin.password')) {
        $this->error('Set ADMIN_PASSWORD before the first start.');
        return 1;
    }
    $this->call('db:seed', ['--force' => true]);
})->purpose('First-run setup');
