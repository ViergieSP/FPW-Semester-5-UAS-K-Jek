<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'customer_id',
        'driver_id',
        'driver_vehicle_name',
        'driver_license_plate',
        'pickup_location_id',
        'pickup_address',
        'pickup_latitude',
        'pickup_longitude',
        'destination_location_id',
        'destination_address',
        'destination_latitude',
        'destination_longitude',
        'distance_km',
        'total_fare',
        'notes',
        'pickup_time',
        'status',
        'cancellation_reason',
        'taken_at',
        'completed_at',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'total_fare' => 'decimal:2',
        'pickup_time' => 'datetime',
        'taken_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pickup_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function getCustomerWaLinkAttribute(): string
    {
        $phone = preg_replace('/^0/', '62', $this->customer->phone_number);
        $vehicleName = $this->driver_vehicle_name ?? $this->driver?->vehicle_name;
        $licensePlate = $this->driver_license_plate ?? $this->driver?->license_plate;
        $vehicleInfo = filled($vehicleName) && filled($licensePlate)
            ? " Saya menggunakan {$vehicleName} ({$licensePlate})."
            : '';
        $message = urlencode("Halo {$this->customer->name}, saya driver K-JEK untuk pesanan {$this->order_code}.{$vehicleInfo} Posisi saya sedang menuju titik jemput.");

        return "https://wa.me/{$phone}?text={$message}";
    }

    public function getDriverWaLinkAttribute(): ?string
    {
        if (! $this->driver || blank($this->driver->phone_number)) {
            return null;
        }

        $phone = preg_replace('/^0/', '62', $this->driver->phone_number);
        $message = urlencode("Halo {$this->driver->name}, saya {$this->customer->name} pemesan K-JEK untuk pesanan {$this->order_code} ({$this->pickup_address} -> {$this->destination_address}).");

        return "https://wa.me/{$phone}?text={$message}";
    }
}
