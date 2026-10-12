<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class BookingPortalController extends Controller
{
    public function index(Request $request)
    {
        $tenant = DemoDataProvider::getCurrentTenant(1);
        $branches = DemoDataProvider::getBranches(1);
        $services = DemoDataProvider::getServices();
        $staff = DemoDataProvider::getStaff(1);

        return view('booking.index', compact('tenant', 'branches', 'services', 'staff'));
    }
}
