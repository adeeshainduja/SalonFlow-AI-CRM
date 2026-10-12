<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function products(Request $request)
    {
        $ctx = $this->getContext($request);
        $products = DemoDataProvider::getProducts();

        return view('inventory.products', array_merge($ctx, compact('products')));
    }

    public function stock(Request $request)
    {
        $ctx = $this->getContext($request);
        $products = DemoDataProvider::getProducts();

        $movements = [
            ['id' => 1, 'date' => '2026-10-12 12:45 PM', 'product' => 'Moroccan Argan Elixir Serum', 'type' => 'Retail Sale (-1)', 'qty' => -1, 'ref' => 'INV-2026-0891', 'staff' => 'Marcus Vance'],
            ['id' => 2, 'date' => '2026-10-11 04:30 PM', 'product' => 'Rosehip Botanical Cleanser', 'type' => 'Backbar Internal Use (-1)', 'qty' => -1, 'ref' => 'USE-4421', 'staff' => 'Chloe Bennett'],
            ['id' => 3, 'date' => '2026-10-10 11:00 AM', 'product' => 'Caviar Repair Shampoo', 'type' => 'Goods Receipt (+24)', 'qty' => 24, 'ref' => 'PO-2026-039', 'staff' => 'Alice Alpha'],
            ['id' => 4, 'date' => '2026-10-09 02:15 PM', 'product' => 'Hyaluronic Hydra Serum', 'type' => 'Inventory Damaged (-1)', 'qty' => -1, 'ref' => 'ADJ-102', 'staff' => 'Alice Alpha'],
        ];

        return view('inventory.stock', array_merge($ctx, compact('products', 'movements')));
    }

    public function suppliers(Request $request)
    {
        $ctx = $this->getContext($request);

        $suppliers = [
            ['id' => 1, 'name' => 'Luxe Cosmetics Group', 'contact_person' => 'Julian Foster', 'email' => 'orders@luxecosmetics.fake', 'phone' => '+1 (800) 452-9901', 'category' => 'Hair Care & Balayage', 'lead_time' => '2-3 business days', 'active_orders' => 1, 'rating' => 4.9],
            ['id' => 2, 'name' => 'DermaBotanica Laboratory', 'contact_person' => 'Dr. Karen Myers', 'email' => 'sales@dermabotanica.fake', 'phone' => '+1 (800) 789-2210', 'category' => 'Skincare & Oxygen Serums', 'lead_time' => '3-4 business days', 'active_orders' => 1, 'rating' => 4.8],
            ['id' => 3, 'name' => 'ProNails & Spa Direct', 'contact_person' => 'Anthony Lee', 'email' => 'supply@pronailsdirect.fake', 'phone' => '+1 (800) 334-8877', 'category' => 'Nail Gel & Spa Tools', 'lead_time' => '1-2 business days', 'active_orders' => 0, 'rating' => 4.7],
        ];

        return view('inventory.suppliers', array_merge($ctx, compact('suppliers')));
    }

    public function purchaseOrders(Request $request)
    {
        $ctx = $this->getContext($request);

        $purchaseOrders = [
            ['id' => 1, 'po_number' => 'PO-2026-042', 'supplier' => 'DermaBotanica Laboratory', 'items_count' => 3, 'total_cost' => 580.00, 'status' => 'Draft', 'ordered_date' => '2026-10-12', 'expected_delivery' => '2026-10-15', 'created_by' => 'Alice Alpha'],
            ['id' => 2, 'po_number' => 'PO-2026-041', 'supplier' => 'Luxe Cosmetics Group', 'items_count' => 5, 'total_cost' => 1240.00, 'status' => 'Ordered', 'ordered_date' => '2026-10-10', 'expected_delivery' => '2026-10-13', 'created_by' => 'Alice Alpha'],
            ['id' => 3, 'po_number' => 'PO-2026-039', 'supplier' => 'Luxe Cosmetics Group', 'items_count' => 4, 'total_cost' => 890.00, 'status' => 'Received', 'ordered_date' => '2026-10-06', 'expected_delivery' => '2026-10-09', 'created_by' => 'Alice Alpha'],
        ];

        return view('inventory.purchase-orders', array_merge($ctx, compact('purchaseOrders')));
    }

    public function stockTransfers(Request $request)
    {
        $ctx = $this->getContext($request);

        $transfers = [
            ['id' => 1, 'transfer_no' => 'TRF-2026-012', 'from_branch' => 'Alpha Downtown Flagship', 'to_branch' => 'Alpha Uptown Boutique', 'items_summary' => '4x Caviar Repair Shampoo, 2x Moroccan Argan', 'status' => 'In Transit', 'requested_by' => 'David Miller', 'date' => '2026-10-11'],
            ['id' => 2, 'transfer_no' => 'TRF-2026-011', 'from_branch' => 'Alpha Downtown Flagship', 'to_branch' => 'Alpha Westside Spa Retreat', 'items_summary' => '6x Organic Cuticle Oil Pen', 'status' => 'Completed', 'requested_by' => 'Chloe Bennett', 'date' => '2026-10-08'],
        ];

        return view('inventory.stock-transfers', array_merge($ctx, compact('transfers')));
    }
}
