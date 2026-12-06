<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('pickup_location_id')
                ->nullable()
                ->after('driver_license_plate')
                ->constrained('locations')
                ->nullOnDelete();

            $table->foreignId('destination_location_id')
                ->nullable()
                ->after('pickup_longitude')
                ->constrained('locations')
                ->nullOnDelete();

            $table->timestamp('pickup_time')
                ->nullable()
                ->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pickup_location_id');
            $table->dropConstrainedForeignId('destination_location_id');
            $table->dropColumn('pickup_time');
        });
    }
};
