<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A ready-made basket is a finished package bought from outside, sold as one piece:
 * its own stock, its contents written as a list (not linked to the shop's products),
 * and no basket from "Build your own". An order for it has no basket and no product lines.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ready_made_baskets', function (Blueprint $table) {
            $table->dropForeign(['basket_id']);
        });
        Schema::table('ready_made_baskets', function (Blueprint $table) {
            $table->unsignedBigInteger('basket_id')->nullable()->change();
            $table->foreign('basket_id')->references('id')->on('baskets')->nullOnDelete();
            $table->unsignedInteger('stock')->default(0)->after('price');
            // [{"name": "Butter croissant", "name_ar": "كرواسون بالزبدة", "quantity": 3}, …]
            $table->json('contents')->nullable()->after('description_ar');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['basket_id']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('basket_id')->nullable()->change();
            $table->foreign('basket_id')->references('id')->on('baskets')->restrictOnDelete();
            // what was inside the package when it was ordered (the team may edit the package later)
            $table->json('ready_made_contents')->nullable()->after('ready_made_basket_id');
        });

        Schema::dropIfExists('ready_made_basket_items');
    }

    public function down(): void
    {
        Schema::create('ready_made_basket_items', function (Blueprint $table) {
            $table->foreignId('ready_made_basket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->primary(['ready_made_basket_id', 'product_id']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('ready_made_contents');
        });
        Schema::table('ready_made_baskets', function (Blueprint $table) {
            $table->dropColumn(['stock', 'contents']);
        });
    }
};
