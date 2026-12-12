<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| The gift guide on the ready-made page: who each basket suits ("for mum", "for a colleague"…).
| Existing baskets get sensible starting values; the admin can change them on the ready-made form.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ready_made_baskets', function (Blueprint $table) {
            $table->json('recipients')->nullable()->after('occasion');
        });

        $start = [
            'the-morning-table' => ['mum', 'family', 'friend'],
            'sunday-brunch' => ['friend', 'family', 'partner'],
            'coffee-lovers' => ['colleague', 'friend', 'him'],
            'get-well-soon' => ['mum', 'family', 'colleague'],
            'sweet-on-you' => ['partner', 'her'],
            'blessed-gathering' => ['family', 'mum', 'colleague'],
        ];
        foreach ($start as $slug => $recipients) {
            DB::table('ready_made_baskets')->where('slug', $slug)->update(['recipients' => json_encode($recipients)]);
        }
    }

    public function down(): void
    {
        Schema::table('ready_made_baskets', function (Blueprint $table) {
            $table->dropColumn('recipients');
        });
    }
};
