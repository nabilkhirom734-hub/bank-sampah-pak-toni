<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Pinjaman Saya') }}"
        subtitle="{{ __('Daftar pinjaman dan riwayat angsuran Anda.') }}"
        separator
    />

    @if (! $this->anggota)
        <div class="rounded-2xl border border-warning/30 bg-warning/10 p-8 text-center flex flex-col items-center justify-center">
            <div class="bg-warning/20 p-4 rounded-full mb-4">
                <x-mary-icon name="o-exclamation-triangle" class="size-10 text-warning" />
            </div>
            <h3 class="text-lg font-bold text-base-content/80">{{ __('Akun Belum Terhubung') }}</h3>
            <p class="text-sm text-base-content/60 mt-1 max-w-md">
                {{ __('Akun Anda belum terhubung ke data anggota koperasi. Silakan hubungi admin untuk melakukan sinkronisasi data.') }}
            </p>
        </div>
    @elseif ($pinjamans->isEmpty())
        <div class="rounded-2xl border-2 border-dashed border-base-content/10 bg-base-100/50 py-16 flex flex-col items-center justify-center text-center">
            <div class="bg-base-200 p-4 rounded-full mb-4">
                <x-mary-icon name="o-document-text" class="size-8 text-base-content/40" />
            </div>
            <h3 class="text-lg font-bold text-base-content/70">{{ __('Tidak ada data pinjaman') }}</h3>
            <p class="text-sm text-base-content/50 mt-1">{{ __('Anda belum memiliki riwayat pinjaman di koperasi ini.') }}</p>
        </div>
    @else
        <div class="space-y-8">
            @foreach ($pinjamans as $pinjaman)
                <div class="rounded-2xl border border-base-content/10 bg-base-100 overflow-hidden shadow-sm hover:border-base-content/20 transition-colors">
                    
                    {{-- Header Ringkasan --}}
                    <div class="p-6 bg-base-200/30 flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b border-base-content/5">
                        <div class="flex items-start gap-4">
                            <div class="bg-primary/10 p-3 rounded-xl hidden sm:block mt-1">
                                <x-mary-icon name="o-banknotes" class="size-6 text-primary" />
                            </div>
                            <div>
                                <div class="text-[10px] font-bold text-base-content/50 uppercase tracking-widest mb-1">Total Pinjaman</div>
                                <div class="text-2xl font-black text-primary">
                                    Rp {{ number_format((float) $pinjaman->jumlah_pinjaman, 0, ',', '.') }}
                                </div>
                                <div class="text-xs font-medium text-base-content/50 mt-1.5 flex items-center gap-1.5">
                                    <x-mary-icon name="o-calendar" class="size-3.5" />
                                    {{ \Carbon\Carbon::parse($pinjaman->tanggal_pencairan ?? $pinjaman->created_at)->translatedFormat('d M Y') }} 
                                    <span class="mx-1">•</span> 
                                    Tenor: {{ $pinjaman->tenor_bulan }} Bulan
                                </div>
                            </div>
                        </div>

                        <div class="text-left md:text-right w-full md:w-auto p-4 md:p-0 bg-base-100 md:bg-transparent rounded-xl border md:border-none border-base-content/5">
                            <div class="text-[10px] font-bold text-base-content/50 uppercase tracking-widest mb-1">Sisa Pembayaran</div>
                            <div class="text-xl font-black text-base-content/80">
                                Rp {{ number_format((float) $pinjaman->sisa_pinjaman, 0, ',', '.') }}
                            </div>
                            <div class="mt-2">
                                @if (strtolower($pinjaman->status) === 'lunas')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-success/10 text-success border border-success/20 uppercase tracking-wider">
                                        <x-mary-icon name="o-check-circle" class="size-3.5 mr-1" /> Lunas
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-info/10 text-info border border-info/20 uppercase tracking-wider">
                                        <x-mary-icon name="o-arrow-path" class="size-3.5 mr-1" /> {{ ucfirst($pinjaman->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Riwayat Pembayaran --}}
                    @if ($pinjaman->angsurans && $pinjaman->angsurans->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-base-100 border-b border-base-content/10">
                                    <tr>
                                        <th class="px-6 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Angsuran Ke-</th>
                                        <th class="px-6 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tanggal Bayar</th>
                                        <th class="px-6 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Jumlah Bayar</th>
                                        <th class="px-6 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-base-content/5">
                                    @foreach ($pinjaman->angsurans as $angsuran)
                                        <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->even ? 'bg-base-content/[0.01]' : '' }}">
                                            
                                            <td class="px-6 py-4 font-bold text-base-content/70 whitespace-nowrap">
                                                {{ $angsuran->angsuran_ke }} <span class="text-base-content/40 font-normal text-xs ml-1">/ {{ $pinjaman->tenor_bulan }}</span>
                                            </td>
                                            
                                            <td class="px-6 py-4 font-medium text-base-content/80 whitespace-nowrap">
                                                {{ \Carbon\Carbon::parse($angsuran->tanggal_bayar)->translatedFormat('d M Y') }}
                                            </td>
                                            
                                            <td class="px-6 py-4 text-right tabular-nums whitespace-nowrap">
                                                <span class="font-bold text-success">
                                                    Rp {{ number_format((float) $angsuran->jumlah_bayar, 0, ',', '.') }}
                                                </span>
                                            </td>
                                            
                                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                                <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-success/10 text-success border border-success/20">
                                                    Berhasil
                                                </span>
                                            </td>
                                            
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-6 text-center text-sm text-base-content/40 italic">
                            Belum ada riwayat pembayaran untuk pinjaman ini.
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>