<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function calendar(Request $request)
    {
        $ctx = $this->getContext($request);
        $appointments = DemoDataProvider::getAppointments();
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);
        $services = DemoDataProvider::getServices();
        $customers = DemoDataProvider::getCustomers();

        return view('operations.calendar', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function appointments(Request $request)
    {
        $ctx = $this->getContext($request);
        $appointments = DemoDataProvider::getAppointments();
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);
        $services = DemoDataProvider::getServices();
        $customers = DemoDataProvider::getCustomers();

        return view('operations.appointments', array_merge($ctx, compact('appointments', 'staff', 'services', 'customers')));
    }

    public function customers(Request $request)
    {
        $ctx = $this->getContext($request);
        $customers = DemoDataProvider::getCustomers();
        $appointments = DemoDataProvider::getAppointments();

        return view('operations.customers', array_merge($ctx, compact('customers', 'appointments')));
    }

    public function services(Request $request)
    {
        $ctx = $this->getContext($request);
        $services = DemoDataProvider::getServices();
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);

        return view('operations.services', array_merge($ctx, compact('services', 'staff')));
    }

    public function staff(Request $request)
    {
        $ctx = $this->getContext($request);
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);
        $services = DemoDataProvider::getServices();

        return view('operations.staff', array_merge($ctx, compact('staff', 'services')));
    }

    public function branches(Request $request)
    {
        $ctx = $this->getContext($request);
        $staff = DemoDataProvider::getStaff($ctx['currentTenant']['id']);

        return view('operations.branches', array_merge($ctx, compact('staff')));
    }

    public function roomsResources(Request $request)
    {
        $ctx = $this->getContext($request);

        $rooms = [
            ['id' => 1, 'name' => 'VIP Luxury Suite 1', 'type' => 'Private Suite', 'capacity' => 2, 'status' => 'Occupied', 'equipment' => 'Hydrafacial Elite, Massage Bed', 'current_booking' => 'Sarah Jenkins (until 12:30 PM)'],
            ['id' => 2, 'name' => 'Color & Balayage Bar', 'type' => 'Styling Zone', 'capacity' => 6, 'status' => 'Available', 'equipment' => '6x Ergonomic Hydraulic Chairs, Heat Lamps', 'current_booking' => 'Open'],
            ['id' => 3, 'name' => 'Facial Suite A', 'type' => 'Skincare Room', 'capacity' => 1, 'status' => 'Occupied', 'equipment' => 'Hyperbaric Oxygen Infuser, LED Bed', 'current_booking' => 'Amanda Brooks (until 12:30 PM)'],
            ['id' => 4, 'name' => 'Aromatherapy Massage Suite B', 'type' => 'Spa Room', 'capacity' => 1, 'status' => 'Reserved', 'equipment' => 'Heated Volcanic Stone Cradle, Sound Therapy', 'current_booking' => 'David Reynolds (04:30 PM)'],
            ['id' => 5, 'name' => 'Nail Couture Lounge', 'type' => 'Manicure & Pedicure', 'capacity' => 4, 'status' => 'Available', 'equipment' => 'Jet Spa Thrones, UV Curing Stations', 'current_booking' => 'Open'],
        ];

        return view('operations.rooms-resources', array_merge($ctx, compact('rooms')));
    }

    public function waitlist(Request $request)
    {
        $ctx = $this->getContext($request);

        $waitlist = [
            ['id' => 1, 'customer' => 'Michael Torres', 'phone' => '+1 (555) 431-9082', 'service' => 'Precision Cut & Style', 'preferred_staff' => 'Elena Rostova', 'party_size' => 1, 'added_time' => '10:15 AM', 'wait_time' => '12 min', 'status' => 'Waiting', 'priority' => 'Normal'],
            ['id' => 2, 'customer' => 'Olivia Martinez', 'phone' => '+1 (555) 321-7654', 'service' => 'Hair Gloss Toner', 'preferred_staff' => 'Any Specialist', 'party_size' => 1, 'added_time' => '10:25 AM', 'wait_time' => '5 min', 'status' => 'Notified', 'priority' => 'Walk-in'],
            ['id' => 3, 'customer' => 'Claire Underwood', 'phone' => '+1 (555) 887-1923', 'service' => 'Hydra-Radiance Facial', 'preferred_staff' => 'Chloe Bennett', 'party_size' => 1, 'added_time' => '10:30 AM', 'wait_time' => 'Just arrived', 'status' => 'Waiting', 'priority' => 'VIP Diamond'],
        ];

        return view('operations.waitlist', array_merge($ctx, compact('waitlist')));
    }
}
