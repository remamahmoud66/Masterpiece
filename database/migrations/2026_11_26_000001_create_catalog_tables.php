<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product categories: Breakfast, Coffee, Sweets, Drinks, Accessories...
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('name_ar', 80);
            $table->string('slug', 90)->unique();
            $table->string('icon', 40)->nullable(); // Bootstrap Icons name
            $table->boolean('is_accessory')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Wicker, Wooden, Gift box...
        Schema::create('basket_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('name_ar', 80);
            $table->string('slug', 90)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('baskets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('basket_type_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('name_ar', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->enum('size', ['small', 'medium', 'large']);
            $table->string('color', 40);
            // Capacity = how many product pieces fit inside.
            $table->unsignedTinyInteger('min_items')->default(1);
            $table->unsignedTinyInteger('max_items');
            $table->decimal('price', 10, 3);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Food, drinks AND accessories (flowers, scarves) live here.
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('name_ar', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->decimal('price', 10, 3);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Birthday, Love, Thank you, Get well soon...
        Schema::create('card_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('name_ar', 80);
            $table->string('slug', 90)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('card_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('name_ar', 120);
            $table->string('slug', 140)->unique();
            $table->decimal('price', 10, 3);
            // Colours used when the customer writes on the card.
            $table->string('paper_color', 9)->default('#FFFDF8');
            $table->string('ink_color', 9)->default('#2B1D16');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // One table for the photos of products, baskets, ready-made baskets and cards.
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->morphs('imageable');
            $table->string('path');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('ready_made_baskets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('basket_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('name_ar', 120);
            $table->string('slug', 140)->unique();
            $table->string('occasion', 60);
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->decimal('price', 10, 3); // bundle price
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ready_made_basket_items', function (Blueprint $table) {
            $table->foreignId('ready_made_basket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->primary(['ready_made_basket_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ready_made_basket_items');
        Schema::dropIfExists('ready_made_baskets');
        Schema::dropIfExists('images');
        Schema::dropIfExists('card_designs');
        Schema::dropIfExists('card_categories');
        Schema::dropIfExists('products');
        Schema::dropIfExists('baskets');
        Schema::dropIfExists('basket_types');
        Schema::dropIfExists('categories');
    }
};
