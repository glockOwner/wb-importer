<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'wb_sales' => ['barcode', 'nm_id', 'income_id'],
            'wb_orders' => ['barcode', 'nm_id', 'income_id'],
            'wb_incomes' => ['barcode', 'nm_id', 'income_id'],
            'wb_stocks' => ['barcode', 'nm_id'],
        ];

        foreach ($columns as $table => $fields) {
            foreach ($fields as $column) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` BIGINT NULL");
            }
        }

        DB::statement('ALTER TABLE `wb_orders` MODIFY `discount_percent` DECIMAL(8, 2) NULL');
    }

    public function down(): void
    {
        $columns = [
            'wb_sales' => ['barcode', 'nm_id', 'income_id'],
            'wb_orders' => ['barcode', 'nm_id', 'income_id'],
            'wb_incomes' => ['barcode', 'nm_id', 'income_id'],
            'wb_stocks' => ['barcode', 'nm_id'],
        ];

        foreach ($columns as $table => $fields) {
            foreach ($fields as $column) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` BIGINT UNSIGNED NULL");
            }
        }

        DB::statement('ALTER TABLE `wb_orders` MODIFY `discount_percent` TINYINT UNSIGNED NULL');
    }
};
