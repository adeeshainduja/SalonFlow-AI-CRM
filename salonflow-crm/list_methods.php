<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$reflection = new ReflectionClass('App\Http\Controllers\FinanceController');
foreach ($reflection->getMethods() as $m) {
    if ($m->class === 'App\Http\Controllers\FinanceController') {
        echo ($m->isPublic() ? 'public ' : 'protected ') . $m->getName() . " (" . implode(', ', array_map(fn($p)=>$p->getName(), $m->getParameters())) . ")\n";
    }
}
