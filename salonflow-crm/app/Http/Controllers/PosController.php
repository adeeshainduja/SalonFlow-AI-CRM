<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        $services = DemoDataProvider::getServices();
        $products = DemoDataProvider::getProducts();
        $customers = DemoDataProvider::getCustomers();
        $staff = DemoDataProvider::getStaff($currentTenant['id']);

        return view('pos.index', compact(
            'currentTenant',
            'branches',
            'currentBranch',
            'services',
            'products',
            'customers',
            'staff'
        ));
    }
}
