<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreReviewRequest;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function create(Order $order): View
    {
        Gate::authorize('review', $order);

        $order->load('driver:id,name,npm,phone_number,vehicle_name,license_plate');

        return view('customer.orders.review', [
            'order' => $order,
        ]);
    }

    public function store(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('review', $order);

        Review::create([
            'order_id' => $order->id,
            'customer_id' => $request->user()->id,
            'driver_id' => $order->driver_id,
            'rating' => (int) $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        return to_route('customer.orders.show', $order)
            ->with('success', 'Terima kasih telah memberikan rating dan ulasan untuk driver.');
    }
}
