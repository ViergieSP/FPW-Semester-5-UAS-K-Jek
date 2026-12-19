<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validated();

        if ($user->isDriver() && isset($validated['vehicle_name'], $validated['license_plate'])) {
            $validated['vehicle_name'] = Str::squish($validated['vehicle_name']);
            $validated['license_plate'] = User::normalizeLicensePlate($validated['license_plate']);
        }

        $user->fill($validated);
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $hasActiveOrder = Order::query()
            ->where(function ($query) use ($user): void {
                $query->where('customer_id', $user->id)
                    ->orWhere('driver_id', $user->id);
            })
            ->whereIn('status', ['open', 'taken', 'on_the_way'])
            ->exists();

        if ($hasActiveOrder) {
            return redirect('/profile')->withErrors([
                'userDeletion' => 'Tidak dapat menghapus akun karena Anda masih memiliki pesanan aktif (dibuka, diambil, atau dalam perjalanan). Selesaikan atau batalkan pesanan tersebut terlebih dahulu.',
            ])->withInput();
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
