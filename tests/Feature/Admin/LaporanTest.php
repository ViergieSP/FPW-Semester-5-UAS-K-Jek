<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_laporan_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Rekapitulasi Transaksi')
            ->assertSee('Filter dan ekspor data pesanan per periode tanggal.');
    }

    public function test_non_admin_cannot_access_laporan(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }

    public function test_laporan_shows_summary_statistics(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'total_fare' => 25000,
            'distance_km' => 5.0,
            'created_at' => '2026-11-25 10:00:00',
            'completed_at' => '2026-11-25 10:30:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'total_fare' => 15000,
            'distance_km' => 3.0,
            'created_at' => '2026-11-25 14:00:00',
            'completed_at' => '2026-11-25 14:20:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'cancelled',
            'total_fare' => 0,
            'distance_km' => 0,
            'created_at' => '2026-11-26 09:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertSee('3')
            ->assertSee('2')
            ->assertSee('1')
            ->assertSee('Rp40.000');
    }

    public function test_laporan_statistics_accurate_on_page_2(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        // Buat 15 order sehingga halaman 2 memiliki 5 order
        for ($i = 1; $i <= 15; $i++) {
            $status = $i <= 10 ? 'completed' : 'cancelled';
            Order::factory()->for($customer, 'customer')->create([
                'driver_id' => $driver->id,
                'status' => $status,
                'total_fare' => $status === 'completed' ? 10000 : 0,
                'distance_km' => 5.0,
                'created_at' => '2026-11-25 10:00:00',
            ]);
        }

        // Halaman 1: 10 order, halaman 2: 5 order
        $responsePage1 = $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['page' => 1]));
        $responsePage2 = $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['page' => 2]));

        $responsePage1->assertOk();
        $responsePage2->assertOk();

        // Statistik harus sama di kedua halaman (15 total, 10 completed, 5 cancelled, Rp100.000)
        $responsePage1->assertSee('15');
        $responsePage1->assertSee('10');
        $responsePage1->assertSee('5');
        $responsePage1->assertSee('Rp100.000');

        $responsePage2->assertSee('15');
        $responsePage2->assertSee('10');
        $responsePage2->assertSee('5');
        $responsePage2->assertSee('Rp100.000');
    }

    public function test_laporan_filter_with_only_start_date(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-ONLY-START-01',
            'created_at' => '2026-11-25 10:00:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-ONLY-START-02',
            'created_at' => '2026-11-27 10:00:00',
        ]);

        // Hanya isi start_date, tanpa end_date
        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'start_date' => '2026-11-26',
            ]));

        $response->assertOk()
            ->assertSee('KJ-ONLY-START-02')
            ->assertDontSee('KJ-ONLY-START-01');
    }

    public function test_laporan_filter_with_only_end_date(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-ONLY-END-01',
            'created_at' => '2026-11-25 10:00:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-ONLY-END-02',
            'created_at' => '2026-11-27 10:00:00',
        ]);

        // Hanya isi end_date, tanpa start_date
        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'end_date' => '2026-11-26',
            ]));

        $response->assertOk()
            ->assertSee('KJ-ONLY-END-01')
            ->assertDontSee('KJ-ONLY-END-02');
    }

    public function test_laporan_filters_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-LAP-001',
            'created_at' => '2026-11-25 10:00:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-LAP-002',
            'created_at' => '2026-11-26 10:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'start_date' => '2026-11-26',
                'end_date' => '2026-11-26',
            ]));

        $response->assertOk()
            ->assertSee('KJ-LAP-002')
            ->assertDontSee('KJ-LAP-001');
    }

    public function test_laporan_export_returns_excel_file(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create(['name' => 'Budi Santoso']);
        $driver = User::factory()->driver()->approved()->create(['name' => 'Andi Wijaya']);

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-EXPORT-01',
            'total_fare' => 20000,
            'distance_km' => 5.0,
            'created_at' => '2026-11-25 10:00:00',
            'completed_at' => '2026-11-25 10:30:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.export'));

        $response->assertStatus(200)
            ->assertHeader('Content-Disposition');

        // Verifikasi isi file .xlsx
        $filePath = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        // Hanya 10 kolom (A sampai J)
        $this->assertSame('J', $sheet->getHighestColumn());

        // Header baris 1
        $this->assertSame('Kode Pesanan', $sheet->getCell('A1')->getValue());
        $this->assertSame('Pelanggan', $sheet->getCell('B1')->getValue());
        $this->assertSame('Driver', $sheet->getCell('C1')->getValue());
        $this->assertSame('Titik Jemput', $sheet->getCell('D1')->getValue());
        $this->assertSame('Titik Tujuan', $sheet->getCell('E1')->getValue());
        $this->assertSame('Jarak (km)', $sheet->getCell('F1')->getValue());
        $this->assertSame('Total Tarif (Rp)', $sheet->getCell('G1')->getValue());
        $this->assertSame('Status', $sheet->getCell('H1')->getValue());
        $this->assertSame('Dibuat pada', $sheet->getCell('I1')->getValue());
        $this->assertSame('Selesai pada', $sheet->getCell('J1')->getValue());

        // Data baris 2
        $this->assertSame('KJ-EXPORT-01', $sheet->getCell('A2')->getValue());
        $this->assertSame('Budi Santoso', $sheet->getCell('B2')->getValue()); // nama, bukan ID
        $this->assertSame('Andi Wijaya', $sheet->getCell('C2')->getValue());  // nama, bukan ID
        $this->assertEquals(20000, $sheet->getCell('G2')->getValue());        // nominal utuh, bukan 20
        $this->assertIsNumeric($sheet->getCell('F2')->getValue());            // jarak numerik
        $this->assertSame('Selesai', $sheet->getCell('H2')->getValue());
    }

    public function test_laporan_export_filters_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-EXPORT-FILTER-01',
            'created_at' => '2026-11-25 10:00:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-EXPORT-FILTER-02',
            'created_at' => '2026-11-27 10:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.export', [
                'start_date' => '2026-11-27',
                'end_date' => '2026-11-27',
            ]));

        $response->assertStatus(200);

        $filePath = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        // Hanya 1 baris data (baris 2) + header (baris 1)
        $this->assertSame(2, $sheet->getHighestRow());
        $this->assertSame('KJ-EXPORT-FILTER-02', $sheet->getCell('A2')->getValue());
        $this->assertNotSame('KJ-EXPORT-FILTER-01', $sheet->getCell('A2')->getValue());
    }

    public function test_laporan_export_with_empty_data(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.export'));

        $response->assertStatus(200);

        $filePath = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        // Hanya baris header, tidak ada baris data
        $this->assertSame(1, $sheet->getHighestRow());
        $this->assertSame('Kode Pesanan', $sheet->getCell('A1')->getValue());
    }

    public function test_laporan_export_requires_admin(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('admin.laporan.export'))
            ->assertForbidden();
    }
}
