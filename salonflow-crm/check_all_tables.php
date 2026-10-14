<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$dbName = config('database.connections.mysql.database');
$tables = DB::select('SHOW TABLES');
$key = 'Tables_in_' . $dbName;
$names = array_map(function($t) use ($key) { return $t->$key; }, $tables);
sort($names);
echo "Total Tables: " . count($names) . "\n";
echo implode(", ", $names) . "\n";
