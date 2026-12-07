<?php

namespace App\Http\Controllers\Admin;

use App\Exports\OrdersExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaporanRequest;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(LaporanRequest $request): View
    {
        Gate::authorize('viewAnyLaporan');

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        $ordersQuery = Order::query()
            ->with(['customer:id,name', 'driver:id,name'])
            ->when($startDate, function ($query) use ($startDate): void {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate): void {
                $query->where('created_at', '<=', $endDate);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $orders = $ordersQuery->paginate(10)->withQueryString();

        $stats = [
            'total_orders' => (clone $ordersQuery)->count(),
            'completed' => (clone $ordersQuery)->where('status', 'completed')->count(),
            'cancelled' => (clone $ordersQuery)->where('status', 'cancelled')->count(),
            'total_revenue' => (clone $ordersQuery)->where('status', 'completed')->sum('total_fare'),
        ];

        return view('admin.laporan.index', [
            'orders' => $orders,
            'stats' => $stats,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function export(LaporanRequest $request)
    {
        Gate::authorize('viewAnyLaporan');

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        /** @var Builder<Order> $query */

        $query = Order::query()
            ->with(['customer:id,name', 'driver:id,name'])
            ->when($startDate, function ($query) use ($startDate): void {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate): void {
                $query->where('created_at', '<=', $endDate);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $filename = 'rekapitulasi-transaksi-'
            . ($startDate ? $startDate->format('Ymd') : 'awal')
            . '-'
            . ($endDate ? $endDate->format('Ymd') : 'akhir')
            . '.xlsx';

        return Excel::download(new OrdersExport($query), $filename);
    }
}
