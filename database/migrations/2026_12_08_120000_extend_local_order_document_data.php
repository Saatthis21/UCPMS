<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('vendor_code', 50)->nullable();
            $table->text('vendor_address')->nullable();
        });

        Schema::table('local_orders', function (Blueprint $table) {
            $table->date('required_delivery_date')->nullable();
            // Freeze document information at preparation time, including vendor data.
            $table->json('document_details')->nullable();
        });

        Schema::create('local_order_items', function (Blueprint $table) {
            $table->id('local_order_item_id');
            $table->unsignedBigInteger('local_order_id');
            $table->unsignedBigInteger('request_item_id');
            $table->string('item_name', 100);
            $table->text('item_description')->nullable();
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamps();

            $table->foreign('local_order_id')->references('local_order_id')->on('local_orders');
            $table->foreign('request_item_id')->references('request_item_id')->on('request_items');
            $table->unique(['local_order_id', 'request_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_order_items');
        Schema::table('local_orders', function (Blueprint $table) {
            $table->dropColumn(['required_delivery_date', 'document_details']);
        });
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn(['vendor_code', 'vendor_address']);
        });
    }
};
