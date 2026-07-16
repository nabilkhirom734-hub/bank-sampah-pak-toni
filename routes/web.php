<?php

use App\Models\Article;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// PENCEGAH NYASAR KE /HOME BAWAAN LARAVEL
Route::redirect('/home', '/dashboard');

Route::view('/edukasi', 'public.edukasi-index')->name('public.edukasi.index');
Route::get('/edukasi/{article:slug}', function (Article $article) {
    abort_unless($article->isPublished(), 404);

    return view('public.edukasi-show', ['article' => $article]);
})->name('public.edukasi.show');

Route::view('/merchandise', 'public.merchandise-index')->name('public.merchandise.index');

// ─── Checkout Midtrans (publik, tanpa auth) ─────────────────────────────────
Route::post('/checkout', [App\Http\Controllers\CheckoutController::class, 'store'])->name('checkout.store');

// ─── Midtrans Webhook (tanpa CSRF — Midtrans mengirim POST langsung) ────────
Route::post('/midtrans/notification', [App\Http\Controllers\MidtransWebhookController::class, 'handle'])
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
    ->name('midtrans.notification');

// ─── RajaOngkir — API publik untuk halaman Merchandise (tanpa auth) ─────────
// Dipisah dari route admin supaya halaman publik bisa mengakses tanpa login.
Route::prefix('ongkir')->name('ongkir.')->group(function () {
    Route::get('/provinsi', [App\Http\Controllers\RajaOngkirController::class, 'province'])->name('province');
    Route::get('/kota/{id}', [App\Http\Controllers\RajaOngkirController::class, 'city'])->name('city');
    Route::get('/kecamatan/{id}', [App\Http\Controllers\RajaOngkirController::class, 'subdistrict'])->name('subdistrict');
    Route::post('/hitung', [App\Http\Controllers\RajaOngkirController::class, 'cost'])->name('cost');
});

// Custom OTP flow (replaces Fortify's link-based reset + verification).
Route::middleware('guest')->group(function () {
    Route::livewire('forgot-password', 'pages::auth.forgot-password')->name('password.request');
    Route::livewire('forgot-password/reset', 'pages::auth.reset-password')->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::livewire('verify-email', 'pages::auth.verify-email')->name('verification.notice');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        $user = auth()->user();

        // ===============================================================
        // POLISI LALU LINTAS: MENGGUNAKAN FUNGSI isAdmin() BAWAAN SISTEM
        // ===============================================================
        if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // ===============================================================
        // LOGIKA UNTUK NASABAH / USER BIASA
        // ===============================================================
        $balance       = $user?->balance;
        $saldoTersedia = (float) ($balance?->saldo_tersedia ?? 0);
        $saldoTertahan = (float) ($balance?->saldo_tertahan ?? 0);
        $points        = (int)   ($balance?->points ?? 0);
        $totalBerat    = (float) \App\Models\SavingTransaction::where('user_id', $user->id)->sum('total_weight');

        $recentSavings = \App\Models\SavingTransaction::with('items')
            ->where('user_id', $user->id)
            ->orderByDesc('transacted_at')
            ->limit(5)
            ->get();

        $chartData = collect();
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $row = \App\Models\SavingTransaction::where('user_id', $user->id)
                ->whereBetween('transacted_at', [
                    $month->copy()->startOfMonth(),
                    $month->copy()->endOfMonth()
                ])
                ->selectRaw('COALESCE(SUM(total_value),0) as nilai, COALESCE(SUM(total_weight),0) as berat')
                ->first();
            $chartData->push([
                'label' => $month->translatedFormat('M Y'),
                'nilai' => (float) $row->nilai,
                'berat' => (float) $row->berat,
            ]);
        }

        $anggota          = $user?->koperasiAnggota;
        $isMember         = $anggota !== null;
        $totalSimpanan    = $isMember ? $anggota->total_simpanan : 0;
        $saldoSukarela    = $isMember ? $anggota->saldo_sukarela : 0;
        $sisaPinjaman     = $isMember ? $anggota->sisa_pinjaman : 0;
        $pinjamanBerjalan = $isMember ? $anggota->pinjamans()->where('status', 'berjalan')->count() : 0;
        $pinjamanTerakhir = $isMember ? $anggota->pinjamans()->latest('tanggal_pengajuan')->first() : null;

        return view('pages.user.dashboard', compact(
            'saldoTersedia', 'saldoTertahan', 'points', 'totalBerat',
            'recentSavings', 'chartData',
            'isMember', 'anggota', 'totalSimpanan', 'saldoSukarela',
            'sisaPinjaman', 'pinjamanBerjalan', 'pinjamanTerakhir'
        ));
    })->name('dashboard');

    // Nasabah Bank Sampah
    Route::livewire('saldo', 'pages::nasabah.saldo')->name('nasabah.saldo');
    Route::livewire('transaksi', 'pages::nasabah.transaksi')->name('nasabah.transaksi');
    Route::livewire('pencairan-saya', 'pages::nasabah.pencairan')->name('nasabah.pencairan');
    Route::livewire('poin', 'pages::nasabah.poin')->name('nasabah.poin');

    // Koperasi Member Panel
    Route::middleware('role:koperasi')
        ->prefix('koperasi')
        ->name('koperasi.member.')
        ->group(function () {
            Route::get('simpanan-saya', \App\Livewire\KoperasiMember\SimpananSaya::class)->name('simpanan');
            Route::get('pinjaman-saya', \App\Livewire\KoperasiMember\PinjamanSaya::class)->name('pinjaman');
        });
});

Route::middleware(['auth', 'verified', 'role:admin,owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::livewire('manajemen-user', 'pages::admin.manajemen-user.index')->name('user.index');
        Route::livewire('nasabah', 'pages::admin.nasabah.index')->name('nasabah.index');
        Route::livewire('kategori-sampah', 'pages::admin.waste-category.index')->name('waste-category.index');
        Route::livewire('barang-sampah', 'pages::admin.waste-item.index')->name('waste-item.index');
        Route::livewire('master-poin', 'pages::admin.point-rule.index')->name('point-rule.index');
        Route::livewire('nabung', 'pages::admin.saving.index')->name('saving.index');
        Route::livewire('nabung/baru', 'pages::admin.saving.create')->name('saving.create');
        Route::livewire('release-saldo', 'pages::admin.release.index')->name('release.index');
        Route::livewire('pencairan', 'pages::admin.withdrawal.index')->name('withdrawal.index');
        Route::livewire('histori-poin', 'pages::admin.point-history.index')->name('point-history.index');
        Route::livewire('sedekah', 'pages::admin.sedekah.index')->name('sedekah.index');
        Route::livewire('sedekah/baru', 'pages::admin.sedekah.create')->name('sedekah.create');
        Route::livewire('inventory', 'pages::admin.inventory.index')->name('inventory.index');
        Route::livewire('inventory/movements', 'pages::admin.inventory.movements')->name('inventory.movements');
        Route::livewire('mitra', 'pages::admin.partner.index')->name('partner.index');
        Route::livewire('penjualan', 'pages::admin.sales.index')->name('sales.index');
        Route::livewire('penjualan/baru', 'pages::admin.sales.create')->name('sales.create');
        Route::livewire('penjualan-produk', 'pages::admin.product-sale.index')->name('product-sale.index');
        Route::livewire('penjualan-produk/baru', 'pages::admin.product-sale.create')->name('product-sale.create');
        Route::livewire('produk', 'pages::admin.product.index')->name('product.index');
        Route::livewire('pengolahan', 'pages::admin.processing.index')->name('processing.index');
        Route::livewire('pengolahan/baru', 'pages::admin.processing.create')->name('processing.create');
        Route::livewire('artikel', 'pages::admin.article.index')->name('article.index');
        Route::livewire('tukar-poin', 'pages::admin.redemption.index')->name('redemption.index');
        Route::livewire('tukar-poin-saldo', 'pages::admin.point-cash-out.index')->name('point-cash-out.index');
        // Raja Ongkir (admin)
        Route::prefix('rajaongkir')->group(function () {
            Route::get('/province', [App\Http\Controllers\RajaOngkirController::class, 'province']);
            Route::get('/city/{id}', [App\Http\Controllers\RajaOngkirController::class, 'city']);
            Route::get('/subdistrict/{id}', [App\Http\Controllers\RajaOngkirController::class, 'subdistrict']);
            Route::post('/cost', [App\Http\Controllers\RajaOngkirController::class, 'cost']);
        });
        // Modul Koperasi
        Route::prefix('koperasi')->name('koperasi.')->group(function () {
            Route::get('dashboard', \App\Livewire\Actions\Dashboard::class)->name('dashboard');
            Route::get('anggota', \App\Livewire\Actions\Anggota::class)->name('anggota');
            Route::get('simpanan', \App\Livewire\Actions\Simpanan::class)->name('simpanan');
            Route::get('penarikan-sukarela', \App\Livewire\Actions\PenarikanSukarela::class)->name('penarikan-sukarela');
            Route::get('pinjaman', \App\Livewire\Actions\Pinjaman::class)->name('pinjaman'); 
            Route::get('laporan', \App\Livewire\Actions\Laporan::class)->name('laporan');
            Route::get('pengaturan', \App\Livewire\Actions\Pengaturan::class)->name('pengaturan');
        });
    });

require __DIR__.'/settings.php';