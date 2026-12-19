<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderBoardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'pickup' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
        ]);
        $search = $filters['search'] ?? null;
        $pickup = $filters['pickup'] ?? null;
        $destination = $filters['destination'] ?? null;

        $orders = Order::query()
            ->with('customer:id,name')
            ->where('status', 'open')
            ->whereNull('driver_id')
            ->when($search !== null, function (Builder $query) use ($search): void {
                $keyword = '%'.Str::lower((string) $search).'%';
                $query->where(function (Builder $query) use ($keyword): void {
                    $query->whereRaw('LOWER(order_code) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(pickup_address) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(destination_address) LIKE ?', [$keyword])
                        ->orWhereRaw('LOWER(notes) LIKE ?', [$keyword]);
                });
            })
            ->when($pickup !== null, function (Builder $query) use ($pickup): void {
                $query->whereRaw('LOWER(pickup_address) LIKE ?', ['%'.Str::lower((string) $pickup).'%']);
            })
            ->when($destination !== null, function (Builder $query) use ($destination): void {
                $query->whereRaw('LOWER(destination_address) LIKE ?', ['%'.Str::lower((string) $destination).'%']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('driver.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
        ]);
    }

    public function take(Request $request, Order $order): RedirectResponse
    {
        $driver = $request->user();

        if (! $driver instanceof User) {
            abort(403);
        }

        if (! $driver->hasVehicleDetails()) {
            return to_route('driver.orders.index')
                ->with('error', 'Lengkapi nama kendaraan dan plat nomor pada profil Anda sebelum mengambil pesanan.');
        }

        Gate::authorize('take', $order);

        try {
            $takeResult = DB::transaction(function () use ($driver, $order): string {
                User::query()->whereKey($driver->id)->lockForUpdate()->first();

                $hasActiveOrder = Order::query()
                    ->where('driver_id', $driver->id)
                    ->whereIn('status', ['taken', 'on_the_way'])
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveOrder) {
                    return 'active';
                }

                $availableOrder = Order::query()
                    ->whereKey($order->getKey())
                    ->where('status', 'open')
                    ->whereNull('driver_id')
                    ->lockForUpdate()
                    ->first();

                if ($availableOrder === null) {
                    return 'unavailable';
                }

                $availableOrder->driver()->associate($driver);
                $availableOrder->driver_vehicle_name = $driver->vehicle_name;
                $availableOrder->driver_license_plate = $driver->license_plate;
                $availableOrder->status = 'taken';
                $availableOrder->taken_at = now();
                $availableOrder->save();

                return 'taken';
            });
        } catch (UniqueConstraintViolationException) {
            return 'active';
        }

        if ($takeResult === 'active') {
            return to_route('driver.orders.index')
                ->with('error', 'Selesaikan pesanan aktif Anda sebelum mengambil pesanan baru.');
        }

        if ($takeResult === 'unavailable') {
            return to_route('driver.orders.index')
                ->with('error', 'Pesanan ini sudah diambil atau tidak lagi tersedia.');
        }

        return to_route('driver.orders.index')
            ->with('success', 'Pesanan berhasil diambil.');
    }

    public function markOnTheWay(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('updateStatus', $order);

        $updated = DB::transaction(function () use ($order): bool {
            $assignedOrder = Order::query()
                ->whereKey($order->getKey())
                ->where('status', 'taken')
                ->lockForUpdate()
                ->first();

            if ($assignedOrder === null) {
                return false;
            }

            $assignedOrder->status = 'on_the_way';
            $assignedOrder->save();

            return true;
        });

        if (! $updated) {
            return to_route('driver.dashboard')
                ->with('error', 'Pesanan tidak dapat diubah dari status saat ini.');
        }

        return to_route('driver.dashboard')
            ->with('success', 'Perjalanan telah dimulai.');
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('updateStatus', $order);

        $updated = DB::transaction(function () use ($order): bool {
            $assignedOrder = Order::query()
                ->whereKey($order->getKey())
                ->where('status', 'on_the_way')
                ->lockForUpdate()
                ->first();

            if ($assignedOrder === null) {
                return false;
            }

            $assignedOrder->status = 'completed';
            $assignedOrder->completed_at = now();
            $assignedOrder->save();

            return true;
        });

        if (! $updated) {
            return to_route('driver.dashboard')
                ->with('error', 'Pesanan hanya dapat diselesaikan setelah perjalanan dimulai.');
        }

        return to_route('driver.dashboard')
            ->with('success', 'Pesanan berhasil diselesaikan.');
    }

    public function history(Request $request): View
    {
        $driver = $request->user();

        if (! $driver instanceof User) {
            abort(403);
        }

        $filters = $request->validate([
            'status' => ['nullable', 'in:all,completed,cancelled'],
        ]);
        $statusFilter = $filters['status'] ?? 'all';

        $orders = Order::query()
            ->with('customer:id,name,phone_number')
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['completed', 'cancelled'])
            ->when($statusFilter === 'completed', function (Builder $query): void {
                $query->where('status', 'completed');
            })
            ->when($statusFilter === 'cancelled', function (Builder $query): void {
                $query->where('status', 'cancelled');
            })
            ->orderByDesc('completed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('driver.orders.history', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }
}
