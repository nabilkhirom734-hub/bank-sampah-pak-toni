@php
    // Trik aman: Kita olah datanya di Blade agar 3 jenis simpanan selalu muncul
    // meskipun datanya belum ada di database (akan di-set ke 0).
    $kumpulanSaldo = collect($saldos ?? [])->keyBy('jenis_simpanan');
    
    $listSimpanan = [
        'pokok' => $kumpulanSaldo->get('pokok')->saldo ?? 0,
        'wajib' => $kumpulanSaldo->get('wajib')->saldo ?? 0,
        'sukarela' => $kumpulanSaldo->get('sukarela')->saldo ?? 0,
    ];
@endphp

<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Simpanan Saya') }}"
        subtitle="{{ __('Rincian saldo simpanan koperasi Anda.') }}"
        separator
    />

    @if (! $anggota)
        {{-- State Jika Akun Belum Terhubung --}}
        <div class="rounded-2xl border border-warning/30 bg-warning/10 p-8 text-center flex flex-col items-center justify-center">
            <div class="bg-warning/20 p-4 rounded-full mb-4">
                <x-mary-icon name="o-exclamation-triangle" class="size-10 text-warning" />
            </div>
            <h3 class="text-lg font-bold text-base-content/80">{{ __('Akun Belum Terhubung') }}</h3>
            <p class="text-sm text-base-content/60 mt-1 max-w-md">
                {{ __('Akun Anda belum terhubung ke data anggota koperasi. Silakan hubungi admin untuk melakukan sinkronisasi data.') }}
            </p>
        </div>
    @else
        {{-- Kartu Saldo (Selalu Tampil 3 Sesuai Request) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($listSimpanan as $jenis => $nominal)
                <div class="rounded-2xl bg-base-300/60 border border-base-content/10 p-5 shadow-sm">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-base-content/50 mb-3">
                        <x-mary-icon name="o-wallet" class="size-4" />
                        Simpanan {{ ucfirst($jenis) }}
                    </div>
                    <div class="text-3xl font-black text-primary">
                        Rp {{ number_format((float) $nominal, 0, ',', '.') }}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Header Tabel & Filter Periode --}}
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 pt-2">
            <h3 class="text-lg font-bold text-base-content/80">{{ __('Riwayat Transaksi') }}</h3>
            
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <div class="flex-1 sm:w-40">
                    <x-mary-input type="date" wire:model.live="startDate" icon="o-calendar" class="input-sm" />
                </div>
                <span class="text-base-content/40 font-medium">-</span>
                <div class="flex-1 sm:w-40">
                    <x-mary-input type="date" wire:model.live="endDate" icon="o-calendar" class="input-sm" />
                </div>
            </div>
        </div>

        {{-- Tabel Transaksi --}}
        <div class="rounded-2xl border border-base-content/10 bg-base-100 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-base-200/50 border-b border-base-content/10">
                        <tr>
                            <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tanggal</th>
                            <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Jenis</th>
                            <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tipe</th>
                            <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Jumlah</th>
                            <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] hidden md:table-cell">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-base-content/5">
                        @forelse ($transaksis as $tx)
                            <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->even ? 'bg-base-content/[0.01]' : '' }}">
                                <td class="px-5 py-4 font-semibold text-base-content/80 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($tx->tanggal_transaksi)->format('d M Y') }}
                                </td>
                                <td class="px-5 py-4 font-medium text-base-content/70 capitalize whitespace-nowrap">
                                    {{ $tx->jenis_simpanan }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @if ($tx->tipe === 'setor')
                                        <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-success/10 text-success border border-success/20">
                                            Setor
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-error/10 text-error border border-error/20">
                                            Tarik
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right tabular-nums whitespace-nowrap">
                                    <span class="font-bold text-base {{ $tx->tipe === 'setor' ? 'text-success' : 'text-error' }}">
                                        {{ $tx->tipe === 'setor' ? '+' : '-' }}Rp {{ number_format((float) $tx->jumlah, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-base-content/50 hidden md:table-cell max-w-xs truncate" title="{{ $tx->keterangan }}">
                                    {{ $tx->keterangan ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center text-base-content/40 text-sm">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="bg-base-200 p-3 rounded-full mb-3">
                                            <x-mary-icon name="o-archive-box" class="size-6 text-base-content/40" />
                                        </div>
                                        Belum ada riwayat transaksi pada periode ini.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

       {{-- Pagination (Lebih Aman) --}}
        @if(method_exists($transaksis, 'hasPages') && $transaksis->hasPages())
            <div class="mt-4">
                {{ $transaksis->links() }}
            </div>
        @endif
    @endif
</section>