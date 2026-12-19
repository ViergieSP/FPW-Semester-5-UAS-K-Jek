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

        $baseQuery = Order::query()
            ->when($startDate, function ($query) use ($startDate): void {
                $query->where('created_at', '>=', $startDate);
            })
            ->when($endDate, function ($query) use ($endDate): void {
                $query->where('created_at', '<=', $endDate);
            });

        $stats = (clone $baseQuery)->toBase()
            ->selectRaw(
                'COUNT(*) AS total_orders, '.
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS completed, '.
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS cancelled, '.
                'COALESCE(SUM(CASE WHEN status = ? THEN total_fare ELSE 0 END), 0) AS total_revenue',
                ['completed', 'cancelled', 'completed']
            )
            ->first();

        $stats = [
            'total_orders' => (int) $stats->total_orders,
            'completed' => (int) $stats->completed,
            'cancelled' => (int) $stats->cancelled,
            'total_revenue' => (float) $stats->total_revenue,
        ];

        $ordersQuery = clone $baseQuery;
        $ordersQuery->with(['customer:id,name', 'driver:id:name']);
        $ordersQuery->orderByDesc('created_at');
        $ordersQuery->orderByDesc('id');

        $orders = $ordersQuery->paginate(10)->withQueryString();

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
            .($startDate ? $startDate->format('Ymd') : 'awal')
            .'-'
            .($endDate ? $endDate->format('Ymd') : 'akhir')
            .'.xlsx';

        return Excel::download(new OrdersExport($query), $filename);
    }
}
