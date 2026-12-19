<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Models\Location;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderFareCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const DEFAULT_LATITUDE = -6.32350000;

    private const DEFAULT_LONGITUDE = 107.30620000;

    public function __construct(
        private readonly OrderFareCalculator $fareCalculator,
    ) {}

    public function index(Request $request): View
    {
        $customer = $request->user();

        if (! $customer instanceof User) {
            abort(403);
        }

        $filters = $request->validate([
            'status' => ['nullable', 'in:all,active,completed,cancelled'],
        ]);
        $statusFilter = $filters['status'] ?? 'all';

        $orders = Order::query()
            ->with(['driver:id,name,vehicle_name,license_plate', 'review'])
            ->where('customer_id', $customer->id)
            ->when($statusFilter === 'active', function (Builder $query): void {
                $query->whereIn('status', ['open', 'taken', 'on_the_way']);
            })
            ->when($statusFilter === 'completed', function (Builder $query): void {
                $query->where('status', 'completed');
            })
            ->when($statusFilter === 'cancelled', function (Builder $query): void {
                $query->where('status', 'cancelled');
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.orders.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Order::class);

        $locations = Location::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'latitude', 'longitude', 'address_detail']);

        return view('customer.orders.create', [
            'locations' => $locations,
            'activeFare' => $this->fareCalculator->activeFareSetting(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $customer = $request->user();

        if (! $customer instanceof User) {
            abort(403);
        }

        Gate::authorize('create', Order::class);

        $activeFare = $this->fareCalculator->activeFareSetting();

        if ($activeFare === null) {
            return back()
                ->withInput()
                ->with('error', 'Tarif perjalanan belum tersedia saat ini. Silakan hubungi admin K-JEK.');
        }

        $validated = $request->validated();

        $pickupLocation = filled($validated['pickup_location_id'] ?? null)
            ? Location::query()->find($validated['pickup_location_id'])
            : null;
        $destinationLocation = filled($validated['destination_location_id'] ?? null)
            ? Location::query()->find($validated['destination_location_id'])
            : null;

        $pickupLatitude = $pickupLocation
            ? (float) $pickupLocation->latitude
            : (float) ($validated['pickup_latitude'] ?? self::DEFAULT_LATITUDE);
        $pickupLongitude = $pickupLocation
            ? (float) $pickupLocation->longitude
            : (float) ($validated['pickup_longitude'] ?? self::DEFAULT_LONGITUDE);

        $destinationLatitude = $destinationLocation
            ? (float) $destinationLocation->latitude
            : (float) ($validated['destination_latitude'] ?? self::DEFAULT_LATITUDE);
        $destinationLongitude = $destinationLocation
            ? (float) $destinationLocation->longitude
            : (float) ($validated['destination_longitude'] ?? self::DEFAULT_LONGITUDE);

        $hasPickupCoordinates = $pickupLocation !== null
            || (filled($validated['pickup_latitude'] ?? null) && filled($validated['pickup_longitude'] ?? null));
        $hasDestinationCoordinates = $destinationLocation !== null
            || (filled($validated['destination_latitude'] ?? null) && filled($validated['destination_longitude'] ?? null));

        $distanceKm = ($hasPickupCoordinates && $hasDestinationCoordinates)
            ? $this->fareCalculator->calculateRoadDistanceKm(
                $pickupLatitude,
                $pickupLongitude,
                $destinationLatitude,
                $destinationLongitude,
            )['distance_km']
            : round((float) $validated['distance_km'], 2);

        if ($distanceKm > 100) {
            throw ValidationException::withMessages([
                'distance_km' => 'Jarak tempuh maksimal 100 km. Jarak yang dipilih terlalu jauh.',
            ]);
        }

        $totalFare = $this->fareCalculator->calculateFare($distanceKm, $activeFare);

        $order = Order::create([
            'order_code' => $this->generateOrderCode(),
            'customer_id' => $customer->id,
            'pickup_location_id' => $pickupLocation?->id,
            'pickup_address' => $validated['pickup_address'] ?? $pickupLocation?->name,
            'pickup_latitude' => $pickupLatitude,
            'pickup_longitude' => $pickupLongitude,
            'destination_location_id' => $destinationLocation?->id,
            'destination_address' => $validated['destination_address'] ?? $destinationLocation?->name,
            'destination_latitude' => $destinationLatitude,
            'destination_longitude' => $destinationLongitude,
            'distance_km' => $distanceKm,
            'total_fare' => $totalFare,
            'notes' => $validated['notes'] ?? null,
            'pickup_time' => $validated['pickup_time'],
            'status' => 'open',
        ]);

        return to_route('customer.orders.show', $order)
            ->with('success', 'Pesanan berhasil dibuat dan sedang menunggu driver.');
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'customer:id,name,phone_number',
            'driver:id,name,npm,phone_number,vehicle_name,license_plate',
            'pickupLocation:id,name,category',
            'destinationLocation:id,name,category',
            'review',
        ]);

        return view('customer.orders.show', [
            'order' => $order,
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'cancellation_reason.max' => 'Alasan pembatalan maksimal :max karakter.',
        ]);

        $reason = filled($validated['cancellation_reason'] ?? null)
            ? Str::squish((string) $validated['cancellation_reason'])
            : 'Dibatalkan oleh pemesan.';

        $cancelled = DB::transaction(function () use ($order, $reason): bool {
            $openOrder = Order::query()
                ->whereKey($order->getKey())
                ->where('status', 'open')
                ->whereNull('driver_id')
                ->lockForUpdate()
                ->first();

            if ($openOrder === null) {
                return false;
            }

            $openOrder->status = 'cancelled';
            $openOrder->cancellation_reason = $reason;
            $openOrder->save();

            return true;
        });

        if (! $cancelled) {
            return to_route('customer.orders.show', $order)
                ->with('error', 'Pesanan tidak dapat dibatalkan karena sudah diambil driver.');
        }

        return to_route('customer.orders.show', $order)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'KJ-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }
}
