<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Livewire\Actions\Dashboard;
use App\Livewire\Actions\Pinjaman;
use App\Livewire\Actions\Simpanan;
use App\Models\KoperasiAnggota;
use App\Models\KoperasiKasTransaksi;
use App\Models\KoperasiPinjaman;
use App\Models\KoperasiSimpananTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KoperasiManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bug #7: Dashboard.php memakai DATE_FORMAT() (fungsi khusus MySQL) untuk
     * mengelompokkan grafik kas per bulan. Di SQLite (dipakai test suite ini
     * sesuai phpunit.xml), fungsi ini tidak ada -> query error total setiap kali
     * halaman dibuka. Data 2 bulan berbeda dipakai supaya groupBy benar-benar
     * dieksekusi dengan lebih dari satu grup.
     */
    public function test_dashboard_loads_without_error_even_with_cross_month_data(): void
    {
        $admin = User::factory()->admin()->create();

        KoperasiKasTransaksi::create([
            'sumber' => 'lainnya',
            'tipe' => 'masuk',
            'jumlah' => 100000,
            'tanggal_transaksi' => now()->subMonths(2),
        ]);

        KoperasiKasTransaksi::create([
            'sumber' => 'lainnya',
            'tipe' => 'masuk',
            'jumlah' => 50000,
            'tanggal_transaksi' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(Dashboard::class)
            ->assertSee('Total Kas (Likuid)');
    }

    /**
     * Bug #8: pencarian nama/nomor anggota digabung dengan orWhere() di level
     * query yang SAMA dengan filter jenis simpanan, sehingga secara presedensi
     * SQL filter jenis ikut "dilewati" untuk baris yang cocok pencarian.
     */
    public function test_simpanan_search_does_not_leak_past_jenis_filter(): void
    {
        $admin = User::factory()->admin()->create();

        $anggota = KoperasiAnggota::create([
            'nomor_anggota' => 'KOP-0001',
            'nama' => 'Budi Santoso',
            'no_ktp' => '3201000000000001',
            'status' => 'aktif',
            'tanggal_bergabung' => now()->toDateString(),
        ]);

        KoperasiSimpananTransaksi::create([
            'nomor_transaksi' => 'SIM-TEST-0001',
            'koperasi_anggota_id' => $anggota->id,
            'jenis_simpanan' => 'pokok',
            'tipe' => 'setor',
            'jumlah' => 50000,
            'saldo_sebelum' => 0,
            'saldo_sesudah' => 50000,
            'tanggal_transaksi' => now(),
        ]);

        $this->actingAs($admin);

        // Skenario bocor: cari "Budi" (cocok) tapi filter jenis "sukarela"
        // (transaksinya sebenarnya "pokok") -> seharusnya 0 hasil.
        Livewire::test(Simpanan::class)
            ->set('search', 'Budi')
            ->set('jenisFilter', 'sukarela')
            ->assertDontSee('SIM-TEST-0001');

        // Skenario kontrol: kombinasi yang memang cocok -> harus tetap tampil,
        // supaya fix tidak over-correct dan mematikan pencarian yang sah.
        Livewire::test(Simpanan::class)
            ->set('search', 'Budi')
            ->set('jenisFilter', 'pokok')
            ->assertSee('SIM-TEST-0001');
    }

    /**
     * Pola bug identik dengan test di atas, tapi di halaman Pinjaman
     * (search nama/nomor anggota + statusFilter).
     */
    public function test_pinjaman_search_does_not_leak_past_status_filter(): void
    {
        $admin = User::factory()->admin()->create();

        $anggota = KoperasiAnggota::create([
            'nomor_anggota' => 'KOP-0002',
            'nama' => 'Siti Aisyah',
            'no_ktp' => '3201000000000002',
            'status' => 'aktif',
            'tanggal_bergabung' => now()->toDateString(),
        ]);

        KoperasiPinjaman::create([
            'nomor_pinjaman' => 'PINJ-TEST-0001',
            'koperasi_anggota_id' => $anggota->id,
            'jumlah_pinjaman' => 1000000,
            'tenor_bulan' => 10,
            'angsuran_per_bulan' => 100000,
            'tanggal_pengajuan' => now()->toDateString(),
            'status' => 'diajukan',
            'sisa_pinjaman' => 1000000,
        ]);

        $this->actingAs($admin);

        // Skenario bocor: cari "Siti" (cocok) tapi filter status "berjalan"
        // (status sebenarnya "diajukan") -> seharusnya 0 hasil.
        Livewire::test(Pinjaman::class)
            ->set('search', 'Siti')
            ->set('statusFilter', 'berjalan')
            ->assertDontSee('PINJ-TEST-0001');

        // Skenario kontrol.
        Livewire::test(Pinjaman::class)
            ->set('search', 'Siti')
            ->set('statusFilter', 'diajukan')
            ->assertSee('PINJ-TEST-0001');
    }
}
