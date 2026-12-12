<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "gift experience" features:
 *  - order_cards: the sender's voice message + the recipient's thank-you reply
 *  - orders: "send by phone" (the recipient picks address + date) and the photo of the wrapped basket
 *  - occasions: the customer's family dates, reminded by email a week before
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_cards', function (Blueprint $table) {
            $table->string('voice_path')->nullable()->after('drawing_path');   // sender's recorded voice
            $table->string('reply_name', 80)->nullable()->after('views');
            $table->string('reply_message', 500)->nullable()->after('reply_name');
            $table->timestamp('replied_at')->nullable()->after('reply_message');
        });

        Schema::table('orders', function (Blueprint $table) {
            // address = the sender typed the address; recipient = the recipient chooses it from a link
            $table->enum('delivery_mode', ['address', 'recipient'])->default('address')->after('total');
            $table->string('recipient_token', 40)->nullable()->unique()->after('delivery_mode');
            $table->timestamp('recipient_confirmed_at')->nullable()->after('recipient_token');

            // In "recipient" mode these stay empty until the recipient fills them.
            $table->string('city', 60)->nullable()->change();
            $table->string('area', 100)->nullable()->change();
            $table->string('street', 120)->nullable()->change();
            $table->string('building', 30)->nullable()->change();
            $table->date('delivery_date')->nullable()->change();

            // Photo of the wrapped basket, uploaded by the admin before it leaves.
            $table->string('packed_photo')->nullable()->after('stripe_session_id');
            $table->timestamp('packed_at')->nullable()->after('packed_photo');
        });

        Schema::create('occasions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('person_name', 80);
            $table->string('relation', 40)->nullable();          // mum, brother, friend...
            $table->enum('type', ['birthday', 'anniversary', 'graduation', 'other'])->default('birthday');
            $table->unsignedTinyInteger('month');                 // the date repeats every year
            $table->unsignedTinyInteger('day');
            $table->string('note', 200)->nullable();
            $table->unsignedTinyInteger('remind_days')->default(7);
            $table->date('last_reminded_on')->nullable();         // never email twice for the same year
            $table->timestamps();

            $table->index(['month', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occasions');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_mode', 'recipient_token', 'recipient_confirmed_at', 'packed_photo', 'packed_at']);
        });

        Schema::table('order_cards', function (Blueprint $table) {
            $table->dropColumn(['voice_path', 'reply_name', 'reply_message', 'replied_at']);
        });
    }
};
