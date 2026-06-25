<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $companyId = DB::table('companies')->where('name', 'Default Company')->value('id');

        if (! $companyId) {
            $companyId = DB::table('companies')->insertGetId([
                'name' => 'Default Company',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $accountId = DB::table('accounts')
            ->where('company_id', $companyId)
            ->where('name', 'Default Account')
            ->value('id');

        if (! $accountId) {
            $accountId = DB::table('accounts')->insertGetId([
                'company_id' => $companyId,
                'name' => 'Default Account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('wb_sales', function (Blueprint $table) use ($accountId) {
            if (! Schema::hasColumn('wb_sales', 'account_id')) {
                $table->foreignId('account_id')->default($accountId)->after('id')->constrained('accounts')->cascadeOnDelete();
            }
            $table->dropUnique('wb_sales_g_number_unique');
            $table->unique(['account_id', 'g_number'], 'wb_sales_account_g_number_unique');
            $table->index(['account_id', 'date'], 'wb_sales_account_date_index');
        });

        Schema::table('wb_orders', function (Blueprint $table) use ($accountId) {
            if (! Schema::hasColumn('wb_orders', 'account_id')) {
                $table->foreignId('account_id')->default($accountId)->after('id')->constrained('accounts')->cascadeOnDelete();
            }
            $table->dropUnique('wb_orders_g_number_unique');
            $table->unique(['account_id', 'g_number'], 'wb_orders_account_g_number_unique');
            $table->index(['account_id', 'date'], 'wb_orders_account_date_index');
        });

        Schema::table('wb_incomes', function (Blueprint $table) use ($accountId) {
            if (! Schema::hasColumn('wb_incomes', 'account_id')) {
                $table->foreignId('account_id')->default($accountId)->after('id')->constrained('accounts')->cascadeOnDelete();
            }
            $table->dropUnique('wb_incomes_income_id_unique');
            $table->unique(['account_id', 'income_id'], 'wb_incomes_account_income_id_unique');
            $table->index(['account_id', 'date'], 'wb_incomes_account_date_index');
        });

        Schema::table('wb_stocks', function (Blueprint $table) use ($accountId) {
            if (! Schema::hasColumn('wb_stocks', 'account_id')) {
                $table->foreignId('account_id')->default($accountId)->after('id')->constrained('accounts')->cascadeOnDelete();
            }
            $table->dropUnique('wb_stocks_unique_row');
            $table->unique(
                ['account_id', 'stock_date', 'barcode', 'warehouse_name', 'nm_id', 'tech_size', 'supplier_article'],
                'wb_stocks_account_unique_row'
            );
            $table->index(['account_id', 'stock_date'], 'wb_stocks_account_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('wb_stocks', function (Blueprint $table) {
            $table->dropUnique('wb_stocks_account_unique_row');
            $table->dropIndex('wb_stocks_account_date_index');
            $table->dropConstrainedForeignId('account_id');
            $table->unique(
                ['stock_date', 'barcode', 'warehouse_name', 'nm_id', 'tech_size', 'supplier_article'],
                'wb_stocks_unique_row'
            );
        });

        Schema::table('wb_incomes', function (Blueprint $table) {
            $table->dropUnique('wb_incomes_account_income_id_unique');
            $table->dropIndex('wb_incomes_account_date_index');
            $table->dropConstrainedForeignId('account_id');
            $table->unique('income_id');
        });

        Schema::table('wb_orders', function (Blueprint $table) {
            $table->dropUnique('wb_orders_account_g_number_unique');
            $table->dropIndex('wb_orders_account_date_index');
            $table->dropConstrainedForeignId('account_id');
            $table->unique('g_number');
        });

        Schema::table('wb_sales', function (Blueprint $table) {
            $table->dropUnique('wb_sales_account_g_number_unique');
            $table->dropIndex('wb_sales_account_date_index');
            $table->dropConstrainedForeignId('account_id');
            $table->unique('g_number');
        });
    }
};
