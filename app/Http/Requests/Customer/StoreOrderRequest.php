<?php

namespace App\Http\Requests\Customer;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Order::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pickup_location_id' => $this->filled('pickup_location_id') ? $this->input('pickup_location_id') : null,
            'destination_location_id' => $this->filled('destination_location_id') ? $this->input('destination_location_id') : null,
            'pickup_address' => $this->filled('pickup_address') ? Str::squish((string) $this->input('pickup_address')) : null,
            'destination_address' => $this->filled('destination_address') ? Str::squish((string) $this->input('destination_address')) : null,
            'notes' => $this->filled('notes') ? Str::squish((string) $this->input('notes')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $usesBothZones = $this->filled('pickup_location_id') && $this->filled('destination_location_id');
        $usesMapCoordinates = ($this->filled('pickup_location_id') || ($this->filled('pickup_latitude') && $this->filled('pickup_longitude')))
            && ($this->filled('destination_location_id') || ($this->filled('destination_latitude') && $this->filled('destination_longitude')));

        return [
            'pickup_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'pickup_address' => ['required_without:pickup_location_id', 'nullable', 'string', 'max:255'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'destination_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'destination_address' => ['required_without:destination_location_id', 'nullable', 'string', 'max:255'],
            'destination_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'distance_km' => [($usesBothZones || $usesMapCoordinates) ? 'nullable' : 'required', 'nullable', 'numeric', 'min:0.1', 'max:100'],
            'pickup_time' => [
                'required',
                'date',
                'after_or_equal:'.now()->subMinutes(5)->format('Y-m-d H:i:s'),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['pickup_location_id', 'destination_location_id'])) {
                    return;
                }

                if (
                    $this->filled('pickup_location_id')
                    && $this->filled('destination_location_id')
                    && $this->integer('pickup_location_id') === $this->integer('destination_location_id')
                ) {
                    $validator->errors()->add(
                        'destination_location_id',
                        'Zona tujuan harus berbeda dengan zona jemput.'
                    );
                }
            },
            function (Validator $validator): void {
                $distanceKm = (float) ($this->input('distance_km') ?? 0);

                if ($distanceKm > 100) {
                    $validator->errors()->add(
                        'distance_km',
                        'Jarak tempuh maksimal 100 km. Jarak yang dipilih terlalu jauh.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pickup_location_id' => 'zona jemput',
            'pickup_address' => 'titik jemput',
            'destination_location_id' => 'zona tujuan',
            'destination_address' => 'titik tujuan',
            'distance_km' => 'jarak tempuh',
            'pickup_time' => 'waktu penjemputan',
            'notes' => 'catatan khusus',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pickup_address.required_without' => 'Titik jemput wajib diisi jika tidak memilih zona dari daftar.',
            'destination_address.required_without' => 'Titik tujuan wajib diisi jika tidak memilih zona dari daftar.',
            'distance_km.required' => 'Jarak tempuh wajib diisi jika menggunakan alamat manual.',
            'distance_km.min' => 'Jarak tempuh minimal :min km.',
            'distance_km.max' => 'Jarak tempuh maksimal :max km.',
            'distance_km.custom_max' => 'Jarak tempuh maksimal 100 km. Jarak yang dipilih terlalu jauh.',
            'pickup_time.required' => 'Waktu penjemputan wajib diisi.',
            'pickup_time.date' => 'Format waktu penjemputan tidak valid.',
            'pickup_time.after_or_equal' => 'Waktu penjemputan tidak boleh di masa lalu.',
        ];
    }
}
