<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const PRICES = ['undelivered_amount', 'cancelled_amount', 'refused_amount', 'paid_return_amount'];

    public function up(): void
    {
        foreach (['rate_lists', 'rate_list_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                foreach (self::PRICES as $c) $t->decimal($c, 10, 2)->nullable();
            });
        }
        Schema::table('shipments', function (Blueprint $t) {
            $t->date('scheduled_for')->nullable()->index();
            $t->softDeletes();
            $t->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('areas', fn (Blueprint $t) => $t->text('keywords')->nullable());
        Schema::create('cities', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique(); // matches areas.governorate
            $t->unsignedInteger('operating_days')->default(3);
            $t->string('delivery_window')->nullable();
            $t->timestamps();
        });
        foreach (DB::table('areas')->distinct()->pluck('governorate') as $name) {
            DB::table('cities')->insert(['name' => $name, 'operating_days' => 3, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::table('areas', fn (Blueprint $t) => $t->dropColumn('keywords'));
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('deleted_by');
            $t->dropIndex(['scheduled_for']);
            $t->dropColumn(['scheduled_for', 'deleted_at']);
        });
        foreach (['rate_lists', 'rate_list_items'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(self::PRICES));
        }
    }
};
