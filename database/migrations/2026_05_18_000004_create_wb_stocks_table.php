<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wb_stocks', function (Blueprint $table) {
            $table->id();
            $table->date('stock_date');
            $table->dateTime('last_change_date')->nullable();
            $table->string('supplier_article')->nullable();
            $table->string('tech_size')->nullable();
            $table->bigInteger('barcode')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->boolean('is_supply')->nullable();
            $table->boolean('is_realization')->nullable();
            $table->unsignedInteger('quantity_full')->nullable();
            $table->unsignedInteger('quantity_not_in_orders')->nullable();
            $table->string('warehouse_name')->nullable();
            $table->unsignedInteger('in_way_to_client')->nullable();
            $table->unsignedInteger('in_way_from_client')->nullable();
            $table->bigInteger('nm_id')->nullable();
            $table->string('subject')->nullable();
            $table->string('category')->nullable();
            $table->string('brand')->nullable();
            $table->string('sc_code')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('discount', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(
                ['stock_date', 'barcode', 'warehouse_name', 'nm_id', 'tech_size', 'supplier_article'],
                'wb_stocks_unique_row'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wb_stocks');
    }
};
