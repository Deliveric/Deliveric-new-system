<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('permissions')->nullable(); // ["*"] = everything
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('areas', function (Blueprint $t) {
            $t->id();
            $t->string('governorate');
            $t->string('city')->nullable();
            $t->string('name');
            $t->string('zone')->nullable(); // pricing zone, e.g. Cairo, Giza, Delta, Upper Egypt
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['governorate', 'name']);
        });

        // One table for both shipper price lists and courier commission lists.
        Schema::create('rate_lists', function (Blueprint $t) {
            $t->id();
            $t->string('type'); // price | commission
            $t->string('name');
            $t->decimal('default_amount', 10, 2)->default(0); // used when an area has no row
            $t->decimal('default_return_amount', 10, 2)->default(0);
            $t->decimal('overweight_per_kg', 10, 2)->default(0);
            $t->unsignedInteger('included_kg')->default(5);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['type', 'name']);
        });

        Schema::create('rate_list_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rate_list_id')->constrained('rate_lists')->cascadeOnDelete();
            $t->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $t->decimal('amount', 10, 2)->default(0);        // delivery fee / commission on success
            $t->decimal('return_amount', 10, 2)->default(0); // fee / commission on return
            $t->timestamps();
            $t->unique(['rate_list_id', 'area_id']);
        });

        Schema::create('shippers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('contact_name')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $t->foreignId('price_list_id')->nullable()->constrained('rate_lists')->nullOnDelete();
            $t->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // portal login
            $t->boolean('active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('couriers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('national_id_ref')->nullable();
            $t->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $t->foreignId('commission_list_id')->nullable()->constrained('rate_lists')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // app login
            $t->boolean('active')->default(true);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['couriers', 'shippers', 'rate_list_items', 'rate_lists', 'areas', 'warehouses'] as $x) {
            Schema::dropIfExists($x);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('role_id'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'active']));
        Schema::dropIfExists('roles');
    }
};
