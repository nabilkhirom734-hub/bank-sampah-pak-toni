@php
    use App\Models\Balance;
    use App\Models\SavingTransaction;
    use App\Models\User;
    use App\Models\KoperasiAnggota;
    use App\Models\KoperasiSimpananSaldo;
    use App\Models\KoperasiSimpananTransaksi;
    use App\Models\KoperasiPinjaman;

    $user = auth()->user();
    
    // Cek apakah user yang login memiliki role Admin
    $isAdmin = $user && $user->isAdmin(); 
    
    $rupiah = fn ($value) => 'Rp ' . number_format((float)$value, 0, ',', '.');
@endphp

<x-layouts::app :title="$isAdmin ? __('Dashboard Admin') : __('Dashboard User')">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    @if($isAdmin)
        {{-- ========================================================= --}}
        {{-- TAMPILAN KHUSUS ADMIN: RINGKASAN SELURUH SISTEM             --}}
        {{-- ========================================================= --}}
        @php
            $nasabahCount = User::nasabah()->count();
            $koperasiCount = KoperasiAnggota::where('status', 'aktif')->count();
            $totalTersediaAdmin = (float) Balance::sum('saldo_tersedia');
            $totalSimpananKoperasi = (float) KoperasiSimpananSaldo::whereHas('anggota', function($q) {
                $q->where('status', '!=', 'keluar');
            })->sum('saldo');

            $chartDataAdmin = collect();
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $start = $month->copy()->startOfMonth();
                $end   = $month->copy()->endOfMonth();
                $row = SavingTransaction::whereBetween('transacted_at', [$start, $end])
                    ->selectRaw('COALESCE(SUM(total_value), 0) as total_value, COALESCE(SUM(total_weight), 0) as total_weight')
                    ->first();
                $chartDataAdmin->push([
                    'label'  => $month->translatedFormat('M Y'),
                    'value'  => (float) $row->total_value,
                    'weight' => (float) $row->total_weight,
                ]);
            }

            $komposisiSimpanan = KoperasiSimpananSaldo::selectRaw('jenis_simpanan, SUM(saldo) as total')
                ->whereHas('anggota', fn($q) => $q->where('status', '!=', 'keluar'))
                ->groupBy('jenis_simpanan')
                ->pluck('total', 'jenis_simpanan');
                
            $simpananPokokAdmin = (float) ($komposisiSimpanan['pokok'] ?? 0);
            $simpananWajibAdmin = (float) ($komposisiSimpanan['wajib'] ?? 0);
            $simpananSukarelaAdmin = (float) ($komposisiSimpanan['sukarela'] ?? 0);

            $recentSimpananAdmin = KoperasiSimpananTransaksi::with('anggota')
                ->orderByDesc('tanggal_transaksi')
                ->limit(5)
                ->get();
        @endphp
        
        <div class="w-full space-y-6 pb-12 font-sans" style="background-color: #fdfaf7; min-height: 100vh; padding: 20px; border-radius: 16px;">
            <div class="flex justify-between items-end mb-4">
                <div>
                    <h1 class="text-3xl font-bold uppercase tracking-tight text-gray-800">Dashboard Admin</h1>
                    <p class="text-sm text-gray-400 mt-1">Ringkasan operasional Bank Sampah & Koperasi.</p>
                </div>
            </div>

            {{-- 1. STATS UTAMA ADMIN --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-center">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Nasabah Aktif</span>
                        <x-mary-icon name="o-users" class="size-5 text-[#22c55e]" />
                    </div>
                    <div class="text-3xl font-black text-gray-800">{{ number_format($nasabahCount) }}</div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-center">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Anggota Koperasi</span>
                        <x-mary-icon name="o-building-storefront" class="size-5 text-[#eab308]" />
                    </div>
                    <div class="text-3xl font-black text-gray-800">{{ number_format($koperasiCount) }}</div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-center">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Saldo Bank Sampah</span>
                        <x-mary-icon name="o-banknotes" class="size-5 text-[#22c55e]" />
                    </div>
                    <div class="text-2xl font-black text-[#22c55e]">{{ $rupiah($totalTersediaAdmin) }}</div>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-center">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Kas Koperasi</span>
                        <x-mary-icon name="o-wallet" class="size-5 text-[#3b82f6]" />
                    </div>
                    <div class="text-2xl font-black text-[#3b82f6]">{{ $rupiah($totalSimpananKoperasi) }}</div>
                </div>
            </div>

            {{-- 2. VISUALISASI BANK SAMPAH (2 Kolom) --}}
            <div class="mt-8">
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 mb-4 border-l-4 border-[#22c55e] pl-3">Statistik Bank Sampah</h3>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Nilai Nabung 6 Bulan (Rp)</div>
                        <div class="relative h-64 w-full"><canvas id="adminChartNabung"></canvas></div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Berat Sampah 6 Bulan (kg)</div>
                        <div class="relative h-64 w-full"><canvas id="adminChartBerat"></canvas></div>
                    </div>
                </div>
            </div>

            {{-- 3. AKTIVITAS KOPERASI (3 Kolom: 1 Donut, 2 Table) --}}
            <div class="mt-8">
                <h3 class="text-sm font-black uppercase tracking-widest text-gray-800 mb-4 border-l-4 border-[#3b82f6] pl-3">Aktivitas Koperasi</h3>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    
                    {{-- Donut Chart --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <div class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-4">Komposisi Simpanan</div>
                        <div class="relative w-full flex justify-center h-48"><canvas id="adminChartSimpanan"></canvas></div>
                        <div class="mt-6 flex flex-col gap-3 text-sm">
                            <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                                <span class="flex items-center gap-2 font-medium"><span class="w-3 h-3 rounded-full bg-[#3b82f6]"></span> Pokok</span>
                                <span class="font-bold">{{ $rupiah($simpananPokokAdmin) }}</span>
                            </div>
                            <div class="flex justify-between items-center pb-2 border-b border-gray-50">
                                <span class="flex items-center gap-2 font-medium"><span class="w-3 h-3 rounded-full bg-[#ec4899]"></span> Wajib</span>
                                <span class="font-bold">{{ $rupiah($simpananWajibAdmin) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="flex items-center gap-2 font-medium"><span class="w-3 h-3 rounded-full bg-[#14b8a6]"></span> Sukarela</span>
                                <span class="font-bold">{{ $rupiah($simpananSukarelaAdmin) }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Transaksi --}}
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 lg:col-span-2 flex flex-col">
                        <div class="p-6 border-b border-gray-50">
                            <div class="text-xs font-bold text-gray-400 uppercase tracking-widest">Transaksi Simpanan Terbaru</div>
                        </div>
                        <div class="overflow-x-auto flex-1 p-6 pt-0">
                            <table class="table w-full text-sm mt-4">
                                <thead class="text-xs text-gray-400 uppercase tracking-wider border-b border-gray-50">
                                    <tr>
                                        <th class="font-bold px-0 py-3">Tanggal</th>
                                        <th class="font-bold px-0 py-3">Anggota</th>
                                        <th class="font-bold px-0 py-3 text-center">Jenis</th>
                                        <th class="font-bold px-0 py-3 text-right">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @forelse ($recentSimpananAdmin as $tx)
                                        <tr class="hover:bg-gray-50/50">
                                            <td class="font-medium text-gray-600 px-0 py-3">{{ \Carbon\Carbon::parse($tx->tanggal_transaksi)->format('d/m/y H:i') }}</td>
                                            <td class="px-0 py-3">
                                                <div class="font-bold text-gray-800">{{ $tx->anggota?->nama ?? '—' }}</div>
                                                <div class="text-[11px] text-gray-400 font-mono">{{ $tx->anggota?->nomor_anggota ?? '' }}</div>
                                            </td>
                                            <td class="text-center px-0 py-3"><span class="text-[10px] font-bold uppercase tracking-widest bg-gray-100 text-gray-600 px-2 py-1 rounded">{{ $tx->jenis_simpanan }}</span></td>
                                            <td class="text-right font-black px-0 py-3 {{ $tx->tipe === 'setor' ? 'text-[#22c55e]' : 'text-red-500' }}">
                                                {{ $tx->tipe === 'setor' ? '+' : '-' }}{{ $rupiah((float) $tx->jumlah) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-8 text-gray-400 font-medium">Belum ada transaksi simpanan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const chartLabelsAdmin  = @json($chartDataAdmin->pluck('label'));
                    const chartValuesAdmin  = @json($chartDataAdmin->pluck('value'));
                    const chartWeightsAdmin = @json($chartDataAdmin->pluck('weight'));
                    
                    const simpananPokokAdmin = {{ $simpananPokokAdmin }};
                    const simpananWajibAdmin = {{ $simpananWajibAdmin }};
                    const simpananSukarelaAdmin = {{ $simpananSukarelaAdmin }};

                    if(document.getElementById('adminChartNabung')) {
                        new Chart(document.getElementById('adminChartNabung').getContext('2d'), {
                            type: 'line',
                            data: {
                                labels: chartLabelsAdmin,
                                datasets: [{
                                    label: 'Nilai Nabung (Rp)',
                                    data: chartValuesAdmin,
                                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                    borderColor: '#22c55e',
                                    borderWidth: 3,
                                    fill: true,
                                    tension: 0.4,
                                    pointBackgroundColor: '#fff',
                                    pointBorderColor: '#22c55e',
                                    pointBorderWidth: 2,
                                    pointRadius: 4,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#9ca3af' } },
                                    y: { 
                                        beginAtZero: true, 
                                        border: { display: false }, 
                                        grid: { color: '#f3f4f6' },
                                        ticks: { font: { size: 11 }, color: '#9ca3af', callback: v => 'Rp ' + (v / 1000).toLocaleString('id-ID') + 'k' }
                                    }
                                }
                            }
                        });
                    }

                    if(document.getElementById('adminChartBerat')) {
                        new Chart(document.getElementById('adminChartBerat').getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: chartLabelsAdmin,
                                datasets: [{
                                    label: 'Berat (kg)',
                                    data: chartWeightsAdmin,
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 6,
                                    barPercentage: 0.4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#9ca3af' } },
                                    y: { 
                                        beginAtZero: true, 
                                        border: { display: false }, 
                                        grid: { color: '#f3f4f6' },
                                        ticks: { font: { size: 11 }, color: '#9ca3af' }
                                    }
                                }
                            }
                        });
                    }

                    if(document.getElementById('adminChartSimpanan')) {
                        new Chart(document.getElementById('adminChartSimpanan').getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: ['Pokok', 'Wajib', 'Sukarela'],
                                datasets: [{
                                    data: [simpananPokokAdmin, simpananWajibAdmin, simpananSukarelaAdmin],
                                    backgroundColor: ['#3b82f6', '#ec4899', '#14b8a6'],
                                    borderWidth: 0,
                                    hoverOffset: 10
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '75%',
                                plugins: { legend: { display: false } }
                            }
                        });
                    }
                });
            </script>

        @else
            {{-- ========================================================= --}}
            {{-- TAMPILAN KHUSUS NASABAH/USER BISA (TEMA HIJAU)            --}}
            {{-- ========================================================= --}}
            @php
                $saldoTersedia = 0; $saldoTertahan = 0; $poin = 0; $totalBerat = 0;
                $recentSavings = collect(); $chartLabels = []; $chartWeights = [];
                $riwayatSimpanan = collect(); $pinjamanAktif = null;
                $simpananPokok = 0; $simpananWajib = 0; $simpananSukarela = 0;

                if($user) {
                    $user->load(['balance', 'koperasiAnggota.simpananSaldos']);
                    
                    if($user->isNasabah()) {
                        $saldoTersedia = $user->balance?->balance ?? 0;
                        $poin = $user->balance?->points ?? 0;
                        $recentSavings = SavingTransaction::where('user_id', $user->id)->orderBy('created_at', 'desc')->limit(5)->get();
                        $totalBerat = SavingTransaction::where('user_id', $user->id)->sum('total_weight') ?? 0;

                        for ($i = 5; $i >= 0; $i--) {
                            $month = now()->subMonths($i);
                            $start = $month->copy()->startOfMonth();
                            $end   = $month->copy()->endOfMonth();
                            $weight = SavingTransaction::where('user_id', $user->id)->whereBetween('transacted_at', [$start, $end])->sum('total_weight') ?? 0;
                            $chartLabels[] = $month->translatedFormat('M Y');
                            $chartWeights[] = (float) $weight;
                        }
                    }

                    if ($user->isKoperasi() && $user->koperasiAnggota) {
                        $saldos = $user->koperasiAnggota->simpananSaldos;
                        $simpananPokok = $saldos ? $saldos->where('jenis_simpanan', 'pokok')->first()?->saldo ?? 0 : 0;
                        $simpananWajib = $saldos ? $saldos->where('jenis_simpanan', 'wajib')->first()?->saldo ?? 0 : 0;
                        $simpananSukarela = $saldos ? $saldos->where('jenis_simpanan', 'sukarela')->first()?->saldo ?? 0 : 0;
                        $riwayatSimpanan = KoperasiSimpananTransaksi::where('koperasi_anggota_id', $user->koperasiAnggota->id)->orderBy('tanggal_transaksi', 'desc')->limit(2)->get();
                        $pinjamanAktif = KoperasiPinjaman::where('koperasi_anggota_id', $user->koperasiAnggota->id)->whereNotIn('status', ['lunas'])->first();
                    }
                }
            @endphp
            
            <div class="w-full space-y-6 pb-12 font-sans" style="background-color: #fdfaf7; min-height: 100vh; padding: 20px; border-radius: 16px;">
                @if($user->isNasabah())
                    <div class="bg-[#faf9f6] rounded-2xl border border-gray-100 p-8 shadow-sm">
                        {{-- Header Identitas --}}
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-5">
                                <div class="w-16 h-16 rounded-2xl bg-[#22c55e] flex items-center justify-center text-white text-2xl font-bold">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-3">
                                        <h2 class="text-[22px] font-bold text-gray-800">{{ $user->name }}</h2>
                                        <span class="px-3 py-1 rounded-full bg-[#dcfce7] text-[#166534] text-[10px] font-bold tracking-widest">AKTIF</span>
                                    </div>
                                    <p class="text-[#22c55e] font-bold text-[13px] mt-1">{{ $user->member_code ?? 'BS008' }}</p>
                                </div>
                            </div>
                        </div>
                        
                        {{-- Informasi Kontak --}}
                        <div class="flex flex-wrap items-center gap-8 text-[13px] text-gray-400 mt-6 border-b border-gray-200/60 pb-6 font-medium">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                {{ $user->phone ?? '089007387305' }}
                            </div>
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Bergabung {{ $user->created_at->format('d M Y') }}
                            </div>
                        </div>

                        {{-- Empat Kotak Saldo --}}
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
                            <div class="p-6 rounded-xl border border-gray-100 bg-white">
                                <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Saldo Tersedia</p>
                                <p class="text-2xl font-bold text-[#22c55e]">{{ $rupiah($saldoTersedia) }}</p>
                            </div>
                            <div class="p-6 rounded-xl border border-gray-100 bg-white">
                                <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Saldo Tertahan</p>
                                <p class="text-2xl font-bold text-[#eab308]">{{ $rupiah($saldoTertahan) }}</p>
                            </div>
                            <div class="p-6 rounded-xl border border-gray-100 bg-white">
                                <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Poin Saat Ini</p>
                                <p class="text-2xl font-bold text-[#22c55e]">{{ number_format($poin, 0, ',', '.') }} <span class="text-sm font-normal text-gray-500">pt</span></p>
                            </div>
                            <div class="p-6 rounded-xl border border-gray-100 bg-white">
                                <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Total Ditabung</p>
                                <p class="text-2xl font-bold text-gray-800">{{ number_format($totalBerat, 1, ',', '.') }} <span class="text-sm font-normal text-gray-500">kg</span></p>
                            </div>
                        </div>

                        {{-- Grafik Tren Tabungan --}}
                        <div class="p-6 border border-gray-100 rounded-xl bg-white mt-6">
                            <div class="flex justify-between items-start mb-8">
                                <div>
                                    <h3 class="font-bold text-gray-800 text-[15px]">Tren Tabungan</h3>
                                    <p class="text-[13px] text-gray-400 mt-0.5">Berat sampah (kg) per bulan</p>
                                </div>
                            </div>
                            <div class="relative h-[250px] w-full">
                                <canvas id="userChartBerat"></canvas>
                            </div>
                        </div>
                    </div>
                @endif

                @if($user->isKoperasi() && $user->koperasiAnggota)
                    <div class="bg-[#faf9f6] rounded-2xl border border-gray-100 p-8 shadow-sm mt-6">
                        <div class="flex justify-between items-start mb-6">
                            <h2 class="text-[18px] font-bold text-gray-800">Detail Anggota Koperasi</h2>
                        </div>

                        {{-- Header Identitas Koperasi --}}
                        <div class="bg-white rounded-xl p-6 border border-gray-100 flex justify-between items-start mb-8">
                            <div>
                                <p class="text-[11px] font-bold text-gray-400 mb-1 tracking-wider">{{ $user->koperasiAnggota->nomor_anggota }}</p>
                                <h2 class="text-[22px] font-bold text-gray-800">{{ $user->koperasiAnggota->nama }}</h2>
                            </div>
                            <div class="text-right">
                                <span class="px-3 py-1 rounded-full bg-[#dcfce7] text-[#166534] text-[10px] font-bold tracking-widest">AKTIF</span>
                            </div>
                        </div>

                        {{-- Saldo Simpanan --}}
                        <div class="mb-8">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="p-6 border border-gray-100 rounded-xl bg-white">
                                    <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Pokok</p>
                                    <p class="text-xl font-bold text-gray-800">{{ $rupiah($simpananPokok) }}</p>
                                </div>
                                <div class="p-6 border border-gray-100 rounded-xl bg-white">
                                    <p class="text-[11px] font-bold text-gray-400 mb-2 uppercase tracking-wider">Wajib</p>
                                    <p class="text-xl font-bold text-gray-800">{{ $rupiah($simpananWajib) }}</p>
                                </div>
                                <div class="p-6 border border-[#bbf7d0] rounded-xl bg-[#f0fdf4]">
                                    <p class="text-[11px] font-bold text-[#22c55e] mb-2 uppercase tracking-wider">Sukarela</p>
                                    <p class="text-xl font-bold text-[#22c55e]">{{ $rupiah($simpananSukarela) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    if(document.getElementById('userChartBerat')) {
                        const labels = @json($chartLabels);
                        const dataWeights = @json($chartWeights);

                        new Chart(document.getElementById('userChartBerat').getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Berat Sampah (kg)',
                                    data: dataWeights,
                                    backgroundColor: '#74d89a',
                                    borderRadius: 6,
                                    barPercentage: 0.35
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#9ca3af' } },
                                    y: {
                                        beginAtZero: true,
                                        max: 20,
                                        ticks: { stepSize: 2, font: { size: 11 }, color: '#9ca3af' },
                                        border: { display: false },
                                        grid: { color: '#f3f4f6', drawTicks: false }
                                    }
                                }
                            }
                        });
                    }
                });
            </script>
        @endif
    </x-layouts::app>