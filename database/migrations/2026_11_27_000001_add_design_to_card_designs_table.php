<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The drawing recipe of the card (illustration, colours, layout...),
        // drawn and animated in the browser by public/js/card-render.js.
        Schema::table('card_designs', function (Blueprint $table) {
            $table->json('design')->nullable()->after('ink_color');
        });
    }

    public function down(): void
    {
        Schema::table('card_designs', function (Blueprint $table) {
            $table->dropColumn('design');
        });
    }
};
