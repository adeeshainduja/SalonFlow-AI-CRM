<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function tenants(Request $request)
    {
        $tenants = DemoDataProvider::getSuperAdminTenants();

        $stats = [
            'total_salons' => 4,
            'active_branches' => 10,
            'active_staff' => 73,
            'total_platform_mrr' => '$449,100 / mo',
            'system_health' => '99.98% Uptime',
        ];

        return view('super-admin.tenants', compact('tenants', 'stats'));
    }
}
