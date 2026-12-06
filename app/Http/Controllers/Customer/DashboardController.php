<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $customer = $request->user();

        if (! $customer instanceof User) {
            abort(403);
        }

        /** @var Order|null $activeOrder */
        $activeOrder = Order::query()
            ->with('driver:id,name,npm,phone_number,vehicle_name,license_plate')
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['open', 'taken', 'on_the_way'])
            ->latest('created_at')
            ->latest('id')
            ->first();

        if ($activeOrder instanceof Order) {
            $activeOrder->setRelation('customer', $customer);
        }

        $activeOrdersCount = Order::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['open', 'taken', 'on_the_way'])
            ->count();

        $recentOrders = Order::query()
            ->with('driver:id,name,vehicle_name,license_plate')
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['completed', 'cancelled'])
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();

        $completedCount = Order::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->count();

        $totalOrdersCount = Order::query()
            ->where('customer_id', $customer->id)
            ->count();

        return view('customer.dashboard', [
            'activeOrder' => $activeOrder,
            'activeOrdersCount' => $activeOrdersCount,
            'recentOrders' => $recentOrders,
            'completedCount' => $completedCount,
            'totalOrdersCount' => $totalOrdersCount,
        ]);
    }
}
