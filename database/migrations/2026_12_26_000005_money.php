<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        foreach (['Cash', 'Bank transfer', 'InstaPay', 'Mobile wallet'] as $n) {
            DB::table('payment_types')->insert(['name' => $n, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::create('payment_sheets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // collection = courier hands cash in; payment = company pays a shipper.
        Schema::create('money_reports', function (Blueprint $t) {
            $t->id();
            $t->string('type')->index();
            $t->foreignId('courier_id')->nullable()->constrained('couriers')->restrictOnDelete();
            $t->foreignId('shipper_id')->nullable()->constrained('shippers')->restrictOnDelete();
            $t->unsignedInteger('count');
            $t->decimal('collected', 14, 2);
            $t->decimal('fees', 14, 2);
            $t->decimal('commission', 14, 2);
            $t->decimal('amount', 14, 2); // cash that moves
            $t->boolean('keeps_commission')->default(false);
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('payment_type_id')->nullable()->constrained('payment_types')->restrictOnDelete();
            $t->foreignId('payment_sheet_id')->nullable()->constrained('payment_sheets')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('cash_entries', function (Blueprint $t) {
            $t->id();
            $t->date('entry_date')->index();
            $t->string('direction', 3); // in | out
            $t->decimal('amount', 14, 2);
            $t->string('category');
            $t->string('note', 500)->nullable();
            $t->foreignId('warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $t->foreignId('payment_type_id')->nullable()->constrained('payment_types')->restrictOnDelete();
            $t->foreignId('money_report_id')->nullable()->constrained('money_reports')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('shipments', function (Blueprint $t) {
            $t->timestamp('money_at')->nullable()->index();
            $t->unsignedInteger('money_status_id')->nullable();
            $t->decimal('collected', 12, 2)->nullable();
            $t->decimal('fee_charged', 10, 2)->nullable();
            $t->boolean('fee_missing')->default(false);
            $t->decimal('commission', 10, 2)->nullable();
            $t->foreignId('money_courier_id')->nullable()->constrained('couriers')->restrictOnDelete();
            $t->foreignId('collection_report_id')->nullable()->constrained('money_reports')->restrictOnDelete();
            $t->foreignId('payment_report_id')->nullable()->constrained('money_reports')->restrictOnDelete();
        });

        foreach (DB::table('roles')->where('name', 'Finance')->get() as $role) {
            $perms = json_decode($role->permissions ?? '[]', true) ?: [];
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_unique(array_merge($perms, ['money.view', 'money.manage']))))]);
        }
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            foreach (['money_courier_id', 'collection_report_id', 'payment_report_id'] as $c) $t->dropConstrainedForeignId($c);
            $t->dropIndex(['money_at']);
            $t->dropColumn(['money_at', 'money_status_id', 'collected', 'fee_charged', 'fee_missing', 'commission']);
        });
        foreach (['cash_entries', 'money_reports', 'payment_sheets', 'payment_types'] as $x) Schema::dropIfExists($x);
    }
};
