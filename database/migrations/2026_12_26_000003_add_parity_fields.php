<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            foreach (['sender_name', 'sender_phone', 'sender_address', 'client_id', 'email', 'location', 'product_name', 'service_type', 'size'] as $c) {
                $t->string($c)->nullable();
            }
            $t->unsignedInteger('quantity')->nullable();
        });
        // Member code in the old system, so an import can be run again without duplicates.
        foreach (['users', 'shippers', 'couriers'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('member_code')->nullable()->index());
        }
    }

    public function down(): void
    {
        Schema::table('shipments', fn (Blueprint $t) => $t->dropColumn(['sender_name', 'sender_phone', 'sender_address', 'client_id', 'email', 'location', 'product_name', 'service_type', 'size', 'quantity']));
        foreach (['users', 'shippers', 'couriers'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex([ 'member_code' ]);
                $t->dropColumn('member_code');
            });
        }
    }
};
