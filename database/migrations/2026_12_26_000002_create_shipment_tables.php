<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary(); // same ids as the old system
            $t->string('name');
            $t->string('name_ar');
            $t->json('next_web');
            $t->json('next_app');
            $t->string('reason_group')->nullable();
            $t->string('photo')->nullable();  // optional | required_camera | required
            $t->string('notify')->nullable(); // push | push+whatsapp
            $t->json('prevented_roles')->nullable();
            $t->string('difference_type')->nullable(); // used by the ledger (Phase 3)
            $t->string('otp_type')->nullable();        // shipper | consignee
        });

        Schema::create('reasons', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->string('group')->index();
            $t->string('name');
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('waybill')->nullable()->unique();
            $t->string('order_id')->nullable()->index();
            $t->foreignId('shipper_id')->constrained('shippers')->restrictOnDelete();
            $t->string('consignee_name');
            $t->string('mobile')->index();
            $t->string('mobile2')->nullable();
            $t->string('address', 500);
            $t->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $t->decimal('cod', 12, 2)->default(0);
            $t->decimal('delivery_fee', 10, 2)->default(0); // saved at creation
            $t->decimal('return_fee', 10, 2)->default(0);
            $t->decimal('weight', 8, 2)->default(1);
            $t->string('description')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedInteger('status_id')->index();
            $t->foreign('status_id')->references('id')->on('statuses');
            $t->foreignId('courier_id')->nullable()->constrained('couriers')->restrictOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $t->timestamps();
            $t->index('created_at');
        });

        Schema::create('shipment_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('action');
            $t->unsignedInteger('from_status_id')->nullable();
            $t->unsignedInteger('status_id');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('courier_id')->nullable()->constrained('couriers')->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('reason_id')->nullable();
            $t->longText('photo')->nullable(); // base64 data URI: the server disk is not permanent
            $t->string('note', 500)->nullable();
            $t->timestamp('created_at');
        });

        foreach (require database_path('data/statuses.php') as [$id, $en, $ar, $web, $app, $group, $photo, $notify]) {
            DB::table('statuses')->insert([
                'id' => $id, 'name' => $en, 'name_ar' => $ar,
                'next_web' => json_encode($web), 'next_app' => json_encode($app ?? $web),
                'reason_group' => $group ?: null, 'photo' => $photo ?: null, 'notify' => $notify ?: null,
            ]);
        }

        $reasons = [
            'undelivered' => [3 => 'Wrong Number', 4 => 'Escaped Consignee', 6 => 'Pricing Problem', 7 => 'Delay of Shipping', 8 => 'Duplicated Order',
                11 => 'Damaged Packaging', 12 => 'Mobile closed', 13 => 'No Answer', 14 => 'Wrong Address', 16 => 'Un-Clear Address',
                41 => 'Problem in appointment', 42 => 'Un-Covered Area', 47 => 'Canceled by phone'],
            'cancelled' => [34 => 'Canceled by phone', 39 => 'No Answer', 40 => 'Canceled From Shipper'],
            'time_scheduled' => [45 => 'Client request', 46 => 'Line scheduled'],
            'refused' => [17 => 'Product not Fit', 18 => 'Bad Quality', 20 => 'Escaped Consignee', 22 => 'Pricing Problem', 24 => 'Duplicated Order', 25 => 'Damaged Packaging'],
        ];
        foreach ($reasons as $group => $list) {
            foreach ($list as $id => $name) DB::table('reasons')->insert(compact('id', 'group', 'name'));
        }
    }

    public function down(): void
    {
        foreach (['shipment_logs', 'shipments', 'reasons', 'statuses'] as $t) Schema::dropIfExists($t);
    }
};
