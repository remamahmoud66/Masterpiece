<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| 1. refunded_at — when the team returned the money for an order that was cancelled after it was paid.
|    Until it is set, the admin sees "refund due" on that order (Order::refundDue()).
| 2. Indexes for the queries that run all the time: the admin order list (newest first, by payment state)
|    and the job that releases card orders never paid (payment_method + payment_status + created_at).
|    They only make those reads faster; no data changes.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
            $table->index('created_at');
            $table->index(['payment_method', 'payment_status', 'created_at'], 'orders_payment_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_payment_created_index');
            $table->dropIndex(['created_at']);
            $table->dropColumn('refunded_at');
        });
    }
};
