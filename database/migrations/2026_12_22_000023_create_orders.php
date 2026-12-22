<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Online take-away orders (MASTER_SPEC §15). The feature stays off until an admin enables it.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->boolean('orderable')->default(false);
            $t->date('sold_out_on')->nullable(); // sold out for that day only
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->uuid('request_key')->unique();         // the same form sent twice is one order
            $t->string('public_token', 64)->unique();  // customer's private status link
            $t->string('status', 20)->index();
            $t->string('customer_name', 80)->nullable();   // the three personal fields are erased after the retention period
            $t->string('customer_phone', 20)->nullable()->index();
            $t->string('note', 300)->nullable();
            $t->timestamp('pickup_at')->nullable()->index();
            $t->unsignedInteger('total_cents');
            $t->timestamp('expires_at')->nullable();
            $t->string('reject_reason', 20)->nullable();
            $t->string('reject_message', 200)->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 160);
            $t->unsignedInteger('unit_price_cents');
            $t->unsignedSmallInteger('quantity');
        });
        Schema::create('order_status_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['order_status_events', 'order_items', 'orders'] as $name) Schema::dropIfExists($name);
        Schema::table('menu_items', function (Blueprint $t) { $t->dropColumn(['orderable', 'sold_out_on']); });
    }
};
