<?php

use App\Models\SavingTransaction;
use App\Models\SavingTransactionItem;
use App\Models\SedekahTransaction;
use App\Models\PointHistory;
use App\Models\Redemption;
use App\Models\KoperasiSimpananTransaksi;
use App\Models\KoperasiPinjaman;

$user = auth()->user();

/* Inisialisasi Variabel Default */
$saldoTersedia = 0;
$saldoTertahan = 0;
$poin = 0;
$totalBerat = 0;
$recentSavings = collect();

$chartDataSets = [
    '3'  => ['labels' => [], 'weights' => []],
    '6'  => ['labels' => [], 'weights' => []],
    '12' => ['labels' => [], 'weights' => []],
];

$categoryBreakdown = collect();
$sedekahHistory    = collect();
$pointHistory      = collect();
$redemptionHistory = collect();

$riwayatSimpanan  = collect();
$pinjamanAktif    = null;
$simpananPokok    = 0;
$simpananWajib    = 0;
$simpananSukarela = 0;

if ($user) {
    $user->load(['balance', 'koperasiAnggota.simpananSaldos']);

    /* --- DATA BANK SAMPAH --- */
    if ($user->isNasabah()) {
        $saldoTersedia = $user->balance?->saldo_tersedia ?? 0;
        $saldoTertahan = $user->balance?->saldo_tertahan ?? 0;
        $poin          = $user->balance?->points ?? 0;

        $recentSavings = SavingTransaction::where('user_id', $user->id)
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $totalBerat = SavingTransaction::where('user_id', $user->id)->sum('total_weight') ?? 0;

        $buildChartData = function (int $months) use ($user) {
            $labels  = [];
            $weights = [];
            for ($i = $months - 1; $i >= 0; $i--) {
                $month  = now()->subMonths($i);
                $start  = $month->copy()->startOfMonth();
                $end    = $month->copy()->endOfMonth();
                $weight = SavingTransaction::where('user_id', $user->id)
                    ->whereBetween('transacted_at', [$start, $end])
                    ->sum('total_weight') ?? 0;
                $labels[]  = $month->translatedFormat('M Y');
                $weights[] = (float) $weight;
            }
            return ['labels' => $labels, 'weights' => $weights];
        };

        $chartDataSets = [
            '3'  => $buildChartData(3),
            '6'  => $buildChartData(6),
            '12' => $buildChartData(12),
        ];

        $categoryBreakdown = SavingTransactionItem::query()
            ->whereHas('transaction', fn($q) => $q->where('user_id', $user->id))
            ->selectRaw('category_name_snapshot, SUM(quantity) as total_qty')
            ->groupBy('category_name_snapshot')
            ->orderByDesc('total_qty')
            ->get();

        $sedekahHistory = SedekahTransaction::where('user_id', $user->id)
            ->with('items')
            ->orderByDesc('transacted_at')
            ->limit(5)
            ->get();

        $pointHistory = PointHistory::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $redemptionHistory = Redemption::where('user_id', $user->id)
            ->orderByDesc('redeemed_at')
            ->limit(5)
            ->get();
    }

    /* --- DATA KOPERASI --- */
    if ($user->isKoperasi() && $user->koperasiAnggota) {
        $saldos           = $user->koperasiAnggota->simpananSaldos;
        $simpananPokok    = $saldos ? $saldos->where('jenis_simpanan', 'pokok')->first()?->saldo    ?? 0 : 0;
        $simpananWajib    = $saldos ? $saldos->where('jenis_simpanan', 'wajib')->first()?->saldo    ?? 0 : 0;
        $simpananSukarela = $saldos ? $saldos->where('jenis_simpanan', 'sukarela')->first()?->saldo ?? 0 : 0;

        $riwayatSimpanan = KoperasiSimpananTransaksi::where('koperasi_anggota_id', $user->koperasiAnggota->id)
            ->orderBy('tanggal_transaksi', 'desc')
            ->limit(2)
            ->get();

        $pinjamanAktif = KoperasiPinjaman::where('koperasi_anggota_id', $user->koperasiAnggota->id)
            ->whereNotIn('status', ['lunas'])
            ->first();
    }
}

$rupiah = fn($value) => 'Rp ' . number_format($value, 0, ',', '.');

?>

<x-layouts::app :title="__('Dashboard User')">

    {{-- ─── Inject Chart.js sekali saja ─── --}}
    @once
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
    @endonce

    <style>
        /* ── Reset & Base ── */
        *, *::before, *::after { box-sizing: border-box; }

        .ud-wrap {
            width: 100%;
            min-height: 100vh;
            background: #fdfaf7;
            padding: 20px;
            font-family: ui-sans-serif, system-ui, sans-serif;
        }

        /* ── Outer card ── */
        .ud-card {
            background: #faf9f6;
            border-radius: 16px;
            border: 0.5px solid #e5e7eb;
            padding: 28px;
            margin-bottom: 20px;
        }

        /* ── Profile header ── */
        .ud-profile {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .ud-avatar {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: #22c55e;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            flex-shrink: 0;
            letter-spacing: 1px;
        }
        .ud-name {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ud-badge-aktif {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 99px;
            background: #dcfce7;
            color: #166534;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
        }
        .ud-badge-nonaktif {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 99px;
            background: #e5e7eb;
            color: #6b7280;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
        }
        .ud-code {
            color: #22c55e;
            font-size: 12px;
            font-weight: 700;
            margin-top: 4px;
        }

        /* ── Contact row ── */
        .ud-contacts {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 12px;
            color: #9ca3af;
            margin-top: 18px;
            padding-bottom: 18px;
            border-bottom: 0.5px solid #e5e7eb;
        }
        .ud-contact-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ud-contact-item svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }

        /* ── Saldo cards grid ── */
        .ud-saldo-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 18px;
        }
        @media (max-width: 768px) {
            .ud-saldo-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .ud-saldo-grid { grid-template-columns: 1fr; }
        }

        .ud-saldo-card {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            padding: 18px 20px;
            transition: box-shadow 0.2s ease;
        }
        .ud-saldo-card:hover {
            box-shadow: 0 6px 18px -4px rgba(0,0,0,0.08);
        }
        .ud-saldo-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .ud-saldo-label {
            font-size: 10px;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        .ud-icon-box {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ud-icon-box svg { width: 16px; height: 16px; }
        .ud-val-green  { font-size: 22px; font-weight: 700; color: #22c55e; }
        .ud-val-yellow { font-size: 22px; font-weight: 700; color: #eab308; }
        .ud-val-dark   { font-size: 22px; font-weight: 700; color: #1f2937; }
        .ud-val-unit   { font-size: 13px; font-weight: 400; color: #9ca3af; }

        /* ── Chart card ── */
        .ud-section {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            padding: 22px 24px;
            margin-top: 14px;
            transition: box-shadow 0.2s ease;
        }
        .ud-section:hover {
            box-shadow: 0 6px 18px -4px rgba(0,0,0,0.08);
        }
        .ud-section-title {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
        }
        .ud-section-sub {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 2px;
        }
        .ud-chart-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        /* Period buttons */
        .ud-period-group {
            display: flex;
            background: #f3f4f6;
            border-radius: 8px;
            padding: 3px;
            gap: 3px;
        }
        .ud-period-btn {
            padding: 5px 14px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #6b7280;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
        }
        .ud-period-btn.active,
        .ud-period-btn[data-active="true"] {
            background: #52b774;
            color: #ffffff;
        }
        .ud-period-btn:not(.active):hover {
            color: #374151;
        }

        /* ── Category pills ── */
        .ud-cat-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 4px;
        }
        .ud-cat-pill {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 10px 18px;
            background: #faf9f6;
            border: 0.5px solid #e5e7eb;
            border-radius: 10px;
            min-width: 160px;
        }
        .ud-cat-name { font-size: 12px; font-weight: 600; color: #4b5563; }
        .ud-cat-val  { font-size: 12px; font-weight: 700; color: #22c55e; }

        /* ── History tabs ── */
        .ud-history-wrap {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            margin-top: 14px;
            overflow: hidden;
            transition: box-shadow 0.2s ease;
        }
        .ud-history-wrap:hover {
            box-shadow: 0 6px 18px -4px rgba(0,0,0,0.08);
        }
        .ud-tab-bar {
            display: flex;
            gap: 4px;
            padding: 10px 12px;
            background: #faf9f6;
            border-bottom: 0.5px solid #e5e7eb;
            overflow-x: auto;
        }
        .ud-tab-btn {
            padding: 6px 16px;
            border-radius: 8px;
            border: none;
            background: transparent;
            font-size: 12px;
            font-weight: 700;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.15s;
            white-space: nowrap;
        }
        .ud-tab-btn.active { background: #22c55e; color: #ffffff; }
        .ud-tab-btn:not(.active):hover { background: #f3f4f6; }

        /* ── Table ── */
        .ud-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .ud-table th {
            padding: 10px 20px;
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            border-bottom: 0.5px solid #e5e7eb;
            white-space: nowrap;
        }
        .ud-table th.r { text-align: right; }
        .ud-table td {
            padding: 13px 20px;
            border-bottom: 0.5px solid #f3f4f6;
            color: #6b7280;
            vertical-align: middle;
        }
        .ud-table tr:last-child td { border-bottom: none; }
        .ud-table tr:hover td { background: #fafaf9; }
        .ud-table td.date { font-weight: 600; color: #374151; white-space: nowrap; }
        .ud-table td.r    { text-align: right; white-space: nowrap; }
        .ud-table .c-green  { color: #22c55e; font-weight: 700; }
        .ud-table .c-yellow { color: #eab308; font-weight: 700; }
        .ud-table .c-red    { color: #ef4444; font-weight: 700; }
        .ud-table .c-muted  { color: #9ca3af; }
        .ud-empty {
            text-align: center;
            padding: 28px !important;
            color: #9ca3af !important;
            font-size: 12px !important;
        }

        /* ── Koperasi section ── */
        .ud-kop-header {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            padding: 22px 24px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
        }
        .ud-kop-nomor { font-size: 11px; font-weight: 700; color: #9ca3af; letter-spacing: 0.1em; margin-bottom: 4px; }
        .ud-kop-name  { font-size: 20px; font-weight: 700; color: #1f2937; }
        .ud-kop-sub   { font-size: 12px; color: #6b7280; margin-top: 6px; }
        .ud-kop-addr  { font-size: 12px; color: #9ca3af; margin-top: 2px; }
        .ud-kop-right { text-align: right; }
        .ud-kop-join  { font-size: 11px; color: #9ca3af; margin-top: 10px; }

        .ud-subsection-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 14px;
        }
        .ud-subsection-label svg { width: 18px; height: 18px; color: #9ca3af; }

        .ud-simpanan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        @media (max-width: 600px) {
            .ud-simpanan-grid { grid-template-columns: 1fr; }
        }
        .ud-simpanan-card {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px 22px;
        }
        .ud-simpanan-card.green {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }
        .ud-simpanan-label {
            font-size: 10px;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 8px;
        }
        .ud-simpanan-card.green .ud-simpanan-label { color: #22c55e; }
        .ud-simpanan-val { font-size: 20px; font-weight: 700; color: #1f2937; }
        .ud-simpanan-card.green .ud-simpanan-val   { color: #22c55e; }

        .ud-pinjaman-card {
            background: #ffffff;
            border: 0.5px solid #e5e7eb;
            border-radius: 12px;
            padding: 22px 24px;
        }
        .ud-pinjaman-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }
        .ud-pinjaman-no   { font-weight: 700; color: #1f2937; font-size: 14px; }
        .ud-badge-status  {
            padding: 3px 10px;
            background: #fef3c7;
            color: #d97706;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            border-radius: 6px;
            margin-left: 8px;
        }
        .ud-pinjaman-sisa { font-size: 16px; font-weight: 700; color: #ef4444; }
        .ud-pinjaman-sisa-label { font-size: 12px; color: #9ca3af; }
        .ud-pinjaman-detail {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            font-size: 12px;
        }
        @media (max-width: 600px) {
            .ud-pinjaman-detail { grid-template-columns: 1fr; }
        }
        .ud-pinjaman-detail span:first-child { color: #9ca3af; }
        .ud-pinjaman-detail span:last-child  { font-weight: 700; color: #374151; }
        .ud-pinjaman-note { font-size: 11px; color: #9ca3af; font-style: italic; margin-top: 16px; }

        .ud-empty-dashed {
            border: 1px dashed #d1d5db;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            background: rgba(255,255,255,0.5);
        }
        .ud-empty-dashed p { font-size: 12px; color: #9ca3af; }
    </style>

    <div class="ud-wrap">

        @if ($user)

            {{-- ══════════════════════════════════════════ --}}
            {{-- BAGIAN 1: DASHBOARD NASABAH BANK SAMPAH   --}}
            {{-- ══════════════════════════════════════════ --}}
            @if ($user->isNasabah())
                <div class="ud-card">

                    {{-- ── Profil ── --}}
                    <div class="ud-profile">
                        <div class="ud-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
                        <div>
                            <div class="ud-name">
                                {{ $user->name }}
                                @if ($user->is_member)
    <span class="ud-badge-aktif">AKTIF</span>
@else
    <span class="ud-badge-nonaktif">TIDAK AKTIF</span>
@endif
                            </div>
                            <div class="ud-code">{{ $user->member_code ?? '-' }}</div>
                        </div>
                    </div>

                    {{-- ── Kontak ── --}}
                    <div class="ud-contacts">
                        <div class="ud-contact-item">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            {{ $user->phone ?? '-' }}
                        </div>
                        <div class="ud-contact-item">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Bergabung {{ $user->created_at->format('d M Y') }}
                        </div>
                        <div class="ud-contact-item">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $user->address ?? 'Alamat belum diatur' }}
                        </div>
                    </div>

                    {{-- ── 4 Kartu Saldo ── --}}
                    <div class="ud-saldo-grid">
                        {{-- Saldo Tersedia --}}
                        <div class="ud-saldo-card">
                            <div class="ud-saldo-label-row">
                                <span class="ud-saldo-label">Saldo Tersedia</span>
                                <div class="ud-icon-box" style="background:#dcfce7;">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="#22c55e"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                </div>
                            </div>
                            <div class="ud-val-green">{{ $rupiah($saldoTersedia) }}</div>
                        </div>
                        {{-- Saldo Tertahan --}}
                        <div class="ud-saldo-card">
                            <div class="ud-saldo-label-row">
                                <span class="ud-saldo-label">Saldo Tertahan</span>
                                <div class="ud-icon-box" style="background:#fef3c7;">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="#eab308"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                            </div>
                            <div class="ud-val-yellow">{{ $rupiah($saldoTertahan) }}</div>
                        </div>
                        {{-- Poin --}}
                        <div class="ud-saldo-card">
                            <div class="ud-saldo-label-row">
                                <span class="ud-saldo-label">Poin Saat Ini</span>
                                <div class="ud-icon-box" style="background:#dcfce7;">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="#22c55e"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.951.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                </div>
                            </div>
                            <div class="ud-val-green">
                                {{ number_format($poin, 0, ',', '.') }}
                                <span class="ud-val-unit">pt</span>
                            </div>
                        </div>
                        {{-- Total Berat --}}
                        <div class="ud-saldo-card">
                            <div class="ud-saldo-label-row">
                                <span class="ud-saldo-label">Total Ditabung</span>
                                <div class="ud-icon-box" style="background:#f3f4f6;">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="#6b7280"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                                </div>
                            </div>
                            <div class="ud-val-dark">
                                {{ number_format($totalBerat, 1, ',', '.') }}
                                <span class="ud-val-unit">kg</span>
                            </div>
                        </div>
                    </div>

                    {{-- ── Grafik Tren Tabungan ── --}}
                    <div class="ud-section" x-data="{ period: '6' }">
                        <div class="ud-chart-header">
                            <div>
                                <div class="ud-section-title">Tren Tabungan</div>
                                <div class="ud-section-sub">Berat sampah (kg) per bulan</div>
                            </div>
                            <div class="ud-period-group">
                                <button type="button" class="ud-period-btn"
                                    :class="period === '3' ? 'active' : ''"
                                    @click="period = '3'; updateBeratChart('3')">3 Bulan</button>
                                <button type="button" class="ud-period-btn active"
                                    :class="period === '6' ? 'active' : ''"
                                    @click="period = '6'; updateBeratChart('6')">6 Bulan</button>
                                <button type="button" class="ud-period-btn"
                                    :class="period === '12' ? 'active' : ''"
                                    @click="period = '12'; updateBeratChart('12')">1 Tahun</button>
                            </div>
                        </div>

                        @if ($totalBerat > 0)
                            <div style="position: relative; width: 100%; height: 240px;">
                                <canvas id="userChartBerat"
                                    role="img"
                                    aria-label="Bar chart tren berat sampah yang ditabung per bulan">
                                    Grafik tren tabungan sampah bulanan.
                                </canvas>
                            </div>
                        @else
                            <div style="height:240px; display:flex; align-items:center; justify-content:center;">
                                <span style="font-size:13px; color:#9ca3af;">Belum ada data tabungan untuk ditampilkan.</span>
                            </div>
                        @endif
                    </div>

                    {{-- ── Total Sampah per Kategori ── --}}
                    <div class="ud-section">
                        <div class="ud-section-title" style="margin-bottom:14px;">Total Sampah per Kategori</div>
                        @if ($categoryBreakdown->isEmpty())
                            <p style="font-size:13px; color:#9ca3af; text-align:center; padding:12px 0;">Belum ada data tabungan.</p>
                        @else
                            <div class="ud-cat-pills">
                                @foreach ($categoryBreakdown as $cat)
                                    <div class="ud-cat-pill">
                                        <span class="ud-cat-name">{{ $cat->category_name_snapshot }}</span>
                                        <span class="ud-cat-val">{{ number_format((float) $cat->total_qty, 1, ',', '.') }} kg</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- ── Tab Riwayat ── --}}
                    <div class="ud-history-wrap" x-data="{ tab: 'tabungan' }">
                        <div class="ud-tab-bar">
                            <button type="button" class="ud-tab-btn"
                                :class="tab === 'tabungan' ? 'active' : ''"
                                @click="tab = 'tabungan'">Tabungan</button>
                            <button type="button" class="ud-tab-btn"
                                :class="tab === 'sedekah' ? 'active' : ''"
                                @click="tab = 'sedekah'">Sedekah</button>
                            <button type="button" class="ud-tab-btn"
                                :class="tab === 'poin' ? 'active' : ''"
                                @click="tab = 'poin'">Poin</button>
                            <button type="button" class="ud-tab-btn"
                                :class="tab === 'penukaran' ? 'active' : ''"
                                @click="tab = 'penukaran'">Penukaran</button>
                        </div>

                        {{-- Tabungan --}}
                        <div x-show="tab === 'tabungan'" style="overflow-x:auto;">
                            <table class="ud-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Barang</th>
                                        <th class="r">Berat</th>
                                        <th class="r">Poin</th>
                                        <th class="r">Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentSavings as $trx)
                                        <tr>
                                            <td class="date">{{ $trx->transacted_at->format('d M Y, H:i') }}</td>
                                            <td style="max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                                                title="{{ $trx->items->pluck('item_name_snapshot')->join(', ') }}">
                                                {{ $trx->items->pluck('item_name_snapshot')->take(3)->join(', ') }}{{ $trx->items->count() > 3 ? '…' : '' }}
                                            </td>
                                            <td class="r">{{ number_format((float) $trx->total_weight, 1, ',', '.') }} kg</td>
                                            <td class="r c-green">+{{ $trx->points_awarded }} pt</td>
                                            <td class="r c-green" style="font-size:14px;">{{ $rupiah($trx->total_value) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="ud-empty">Belum ada riwayat tabungan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Sedekah --}}
                        <div x-show="tab === 'sedekah'" x-cloak style="overflow-x:auto;">
                            <table class="ud-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Barang</th>
                                        <th class="r">Berat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($sedekahHistory as $trx)
                                        <tr>
                                            <td class="date">{{ $trx->transacted_at->format('d M Y, H:i') }}</td>
                                            <td style="max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                                                title="{{ $trx->items->pluck('item_name_snapshot')->join(', ') }}">
                                                {{ $trx->items->pluck('item_name_snapshot')->take(3)->join(', ') }}{{ $trx->items->count() > 3 ? '…' : '' }}
                                            </td>
                                            <td class="r" style="font-size:14px; font-weight:700; color:#374151;">{{ number_format((float) $trx->total_weight, 1, ',', '.') }} kg</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="ud-empty">Belum ada riwayat sedekah.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Poin --}}
                        <div x-show="tab === 'poin'" x-cloak style="overflow-x:auto;">
                            <table class="ud-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th class="r">Poin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pointHistory as $ph)
                                        <tr>
                                            <td class="date">{{ $ph->created_at->format('d M Y, H:i') }}</td>
                                            <td style="max-width:280px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $ph->description ?? $ph->type }}</td>
                                            <td class="r" style="font-size:14px; font-weight:700; {{ $ph->points >= 0 ? 'color:#22c55e;' : 'color:#ef4444;' }}">
                                                {{ $ph->points >= 0 ? '+' : '' }}{{ $ph->points }} pt
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="ud-empty">Belum ada riwayat poin.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Penukaran --}}
                        <div x-show="tab === 'penukaran'" x-cloak style="overflow-x:auto;">
                            <table class="ud-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Produk</th>
                                        <th class="r">Jumlah</th>
                                        <th class="r">Poin Terpakai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($redemptionHistory as $rd)
                                        <tr>
                                            <td class="date">{{ $rd->redeemed_at->format('d M Y, H:i') }}</td>
                                            <td style="max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $rd->product_name_snapshot }}</td>
                                            <td class="r">{{ number_format((float) $rd->quantity, 0) }} {{ $rd->unit_snapshot }}</td>
                                            <td class="r c-yellow" style="font-size:14px;">-{{ $rd->points_used }} pt</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="ud-empty">Belum ada riwayat penukaran.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            @endif

            {{-- ══════════════════════════════════════════ --}}
            {{-- BAGIAN 2: DASHBOARD ANGGOTA KOPERASI      --}}
            {{-- ══════════════════════════════════════════ --}}
            @if ($user->isKoperasi() && $user->koperasiAnggota)
                <div class="ud-card">
                    <h2 style="font-size:17px; font-weight:700; color:#1f2937; margin-bottom:20px;">Detail Anggota Koperasi</h2>

                    {{-- Header Identitas --}}
                    <div class="ud-kop-header">
                        <div>
                            <div class="ud-kop-nomor">{{ $user->koperasiAnggota->nomor_anggota }}</div>
                            <div class="ud-kop-name">{{ $user->koperasiAnggota->nama }}</div>
                            <div class="ud-kop-sub">{{ $user->koperasiAnggota->no_ktp }} &bull; {{ $user->koperasiAnggota->no_telepon }}</div>
                            <div class="ud-kop-addr">{{ $user->koperasiAnggota->alamat }}</div>
                        </div>
                        <div class="ud-kop-right">
                            <span class="ud-badge-aktif">AKTIF</span>
                            <div class="ud-kop-join">
                                Bergabung {{ $user->koperasiAnggota->tanggal_bergabung
                                    ? \Carbon\Carbon::parse($user->koperasiAnggota->tanggal_bergabung)->format('d F Y')
                                    : '-' }}
                            </div>
                        </div>
                    </div>

                    {{-- Saldo Simpanan --}}
                    <div class="ud-subsection-label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        Saldo Simpanan
                    </div>
                    <div class="ud-simpanan-grid">
                        <div class="ud-simpanan-card">
                            <div class="ud-simpanan-label">Pokok</div>
                            <div class="ud-simpanan-val">{{ $rupiah($simpananPokok) }}</div>
                        </div>
                        <div class="ud-simpanan-card">
                            <div class="ud-simpanan-label">Wajib</div>
                            <div class="ud-simpanan-val">{{ $rupiah($simpananWajib) }}</div>
                        </div>
                        <div class="ud-simpanan-card green">
                            <div class="ud-simpanan-label">Sukarela</div>
                            <div class="ud-simpanan-val">{{ $rupiah($simpananSukarela) }}</div>
                        </div>
                    </div>

                    {{-- Pinjaman & Angsuran --}}
                    <div class="ud-subsection-label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                        Pinjaman & Angsuran
                    </div>
                    @if ($pinjamanAktif)
                        <div class="ud-pinjaman-card">
                            <div class="ud-pinjaman-top">
                                <div>
                                    <span class="ud-pinjaman-no">{{ $pinjamanAktif->nomor_pinjaman ?? '-' }}</span>
                                    <span class="ud-badge-status">{{ $pinjamanAktif->status ?? 'Berjalan' }}</span>
                                </div>
                                <div>
                                    <span class="ud-pinjaman-sisa-label">Sisa: </span>
                                    <span class="ud-pinjaman-sisa">{{ $rupiah($pinjamanAktif->sisa_pinjaman ?? 0) }}</span>
                                </div>
                            </div>
                            <div class="ud-pinjaman-detail">
                                <div>
                                    <span>Pokok: </span>
                                    <span>{{ $rupiah($pinjamanAktif->jumlah_pinjaman ?? 0) }}</span>
                                </div>
                                <div>
                                    <span>Tenor: </span>
                                    <span>{{ $pinjamanAktif->tenor_bulan ?? 0 }} bulan</span>
                                </div>
                                <div>
                                    <span>Angsuran/bln: </span>
                                    <span>{{ $rupiah($pinjamanAktif->jumlah_angsuran_per_bulan ?? 0) }}</span>
                                </div>
                            </div>
                            <p class="ud-pinjaman-note">Belum ada angsuran dibayar.</p>
                        </div>
                    @else
                        <div class="ud-empty-dashed">
                            <p>Anda tidak memiliki pinjaman aktif saat ini.</p>
                        </div>
                    @endif
                </div>
            @endif

        @endif
    </div>

    {{-- ── Chart.js Script ── --}}
    @if ($user && $user->isNasabah() && $totalBerat > 0)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('userChartBerat');
                if (!canvas) return;

                const chartDataSets = @json($chartDataSets);
                const initial = chartDataSets['6'];

                const beratChart = new Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: initial.labels,
                        datasets: [{
                            label: 'Berat Sampah (kg)',
                            data: initial.weights,
                            backgroundColor: '#86e4a8',
                            borderRadius: 6,
                            barPercentage: 0.5,
                            maxBarThickness: 32
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#1f2937',
                                padding: 10,
                                cornerRadius: 8,
                                displayColors: false,
                                callbacks: {
                                    label: (ctx) => ctx.parsed.y + ' kg'
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: {
                                    font: { size: 11 },
                                    color: '#9ca3af',
                                    autoSkip: true,
                                    maxRotation: 30
                                }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { font: { size: 11 }, color: '#9ca3af' },
                                border: { display: false },
                                grid: { color: '#f3f4f6', drawTicks: false }
                            }
                        }
                    }
                });

                window.updateBeratChart = function (period) {
                    const ds = chartDataSets[period];
                    if (!ds) return;
                    beratChart.data.labels            = ds.labels;
                    beratChart.data.datasets[0].data  = ds.weights;
                    beratChart.update();
                };
            });
        </script>
    @endif

</x-layouts::app>