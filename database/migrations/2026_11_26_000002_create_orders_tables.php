<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('basket_id')->constrained()->restrictOnDelete();
            $table->foreignId('ready_made_basket_id')->nullable()->constrained()->nullOnDelete();

            // Price snapshot: old orders never change when prices change.
            $table->string('basket_name', 120);
            $table->decimal('basket_price', 10, 3);
            $table->decimal('products_total', 10, 3)->default(0);
            $table->decimal('card_price', 10, 3)->default(0);
            $table->decimal('delivery_fee', 10, 3);
            $table->decimal('total', 10, 3);

            // Delivery
            $table->string('recipient_name', 120);
            $table->string('recipient_phone', 20);
            $table->string('city', 60);
            $table->string('area', 100);
            $table->string('street', 120);
            $table->string('building', 30);
            $table->string('floor', 20)->nullable();
            $table->string('address_notes', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('delivery_date');

            // Payment
            $table->enum('payment_method', ['cash', 'card']);
            $table->enum('payment_status', ['unpaid', 'pending', 'paid', 'failed'])->default('unpaid');
            $table->string('stripe_session_id')->nullable();

            $table->enum('status', ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'])
                ->default('pending');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'delivery_date']);
        });

        // Products AND accessories chosen for the order.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 120);
            $table->decimal('unit_price', 10, 3);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 3);
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
        });

        // The personal greeting card (one per order) that becomes a QR code.
        Schema::create('order_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('card_design_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('source', ['template', 'ai']);
            $table->string('sender_name', 80)->nullable();
            $table->text('message')->nullable();
            $table->string('drawing_path')->nullable(); // handwriting PNG
            $table->json('design')->nullable();         // AI design: colours, motif...
            $table->string('qr_token', 40)->unique();
            $table->timestamp('opened_at')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        // One table for favourite products, baskets and ready-made baskets.
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('favoritable');
            $table->timestamps();

            $table->unique(['user_id', 'favoritable_type', 'favoritable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('order_cards');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
