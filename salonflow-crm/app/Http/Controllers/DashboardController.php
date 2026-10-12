<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        $kpis = DemoDataProvider::getDashboardKPIs();
        $liveOps = DemoDataProvider::getLiveOperations();
        $aiData = DemoDataProvider::getAiAssistantData();
        $appointments = DemoDataProvider::getAppointments();
        $staff = DemoDataProvider::getStaff($currentTenant['id']);
        $products = DemoDataProvider::getProducts();
        $stockAlerts = array_filter($products, fn($p) => $p['status'] === 'Low Stock');

        $topServices = [
            ['name' => 'Signature Balayage & Gloss', 'category' => 'Hair', 'revenue' => 1470.00, 'count' => 6, 'percent' => 38],
            ['name' => 'Hydra-Radiance Oxygen Facial', 'category' => 'Skincare', 'revenue' => 825.00, 'count' => 5, 'percent' => 22],
            ['name' => 'Keratin Smooth & Repair', 'category' => 'Hair', 'revenue' => 560.00, 'count' => 2, 'percent' => 15],
            ['name' => 'Royal Spa Pedicure', 'category' => 'Nails', 'revenue' => 425.00, 'count' => 5, 'percent' => 12],
            ['name' => 'Precision Cut & Style', 'category' => 'Hair', 'revenue' => 380.00, 'count' => 4, 'percent' => 10],
            ['name' => 'Swedish Aromatherapy Massage', 'category' => 'Spa', 'revenue' => 140.00, 'count' => 1, 'percent' => 3],
        ];

        return view('dashboard.index', compact(
            'currentTenant',
            'branches',
            'currentBranch',
            'kpis',
            'liveOps',
            'aiData',
            'appointments',
            'staff',
            'topServices',
            'stockAlerts'
        ));
    }
}
