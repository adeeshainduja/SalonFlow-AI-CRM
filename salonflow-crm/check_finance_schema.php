<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

$tables = [
    'sales', 'sale_items', 'payments', 'expenses', 'expense_categories', 
    'incomes', 'income_categories', 'payment_methods', 'bank_accounts', 
    'purchase_orders', 'purchase_order_items', 'suppliers', 
    'payroll_periods', 'payroll_items', 'pos_sessions', 'pos_session_items', 
    'rental_transactions', 'inventory_transactions', 'company_finance_settings',
    'financial_journals', 'finance_accounts', 'journal_entries'
];

foreach ($tables as $table) {
    if (Schema::hasTable($table)) {
        $cols = DB::select("SHOW COLUMNS FROM `{$table}`");
        echo "=== Table: {$table} ===\n";
        foreach ($cols as $col) {
            echo "  {$col->Field} ({$col->Type})" . ($col->Null === 'NO' ? ' NOT NULL' : ' NULL') . ($col->Key ? " [{$col->Key}]" : '') . "\n";
        }
        $count = DB::table($table)->count();
        echo "  [Total rows: {$count}]\n\n";
    } else {
        echo "=== Table: {$table} NOT FOUND ===\n\n";
    }
}
