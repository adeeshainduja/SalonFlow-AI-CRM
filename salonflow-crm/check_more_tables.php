<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tables = [
    'goods_receipts', 'stock_movements', 'payroll_runs', 
    'cash_register_sessions', 'payment_allocations', 'refunds', 
    'tax_rates', 'tenant_settings'
];

foreach ($tables as $table) {
    $cols = DB::select("SHOW COLUMNS FROM `{$table}`");
    echo "=== Table: {$table} ===\n";
    foreach ($cols as $col) {
        echo "  {$col->Field} ({$col->Type})\n";
    }
    $count = DB::table($table)->count();
    echo "  [Rows: {$count}]\n\n";
}
