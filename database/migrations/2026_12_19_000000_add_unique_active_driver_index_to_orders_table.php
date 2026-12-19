<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX orders_driver_id_active_unique ON orders (driver_id) WHERE status IN (\'taken\', \'on_the_way\')');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS orders_driver_id_active_unique');
    }
};
