<?php

use App\Models\SavingTransaction;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Transaksi Nabung')] class extends Component {
    use WithPagination;

    #[Computed]
    public function transactions()
    {
        return SavingTransaction::query()
            ->where('user_id', Auth::id())
            ->with('items')
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->paginate(15);
    }
}; ?>

<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Transaksi Nabung') }}"
        subtitle="{{ __('Riwayat semua transaksi nabung Anda.') }}"
        separator
    />

    <div class="rounded-2xl border border-base-content/10 bg-base-100 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-base-200/50 border-b border-base-content/10">
                    <tr>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tanggal</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Jam</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Kategori Barang</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Kuantitas</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Harga Satuan</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Subtotal</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right border-l border-base-content/10">Total Transaksi</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-center">Poin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-base-content/5">
                    @forelse ($this->transactions as $tx)
                        @php $itemsCount = $tx->items->count(); @endphp
                        
                        @if ($itemsCount > 0)
                            @foreach ($tx->items as $index => $item)
                                <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->parent->even ? 'bg-base-content/[0.01]' : '' }}">
                                    
                                    {{-- Kolom Induk Transaksi (Hanya dirender di baris pertama tiap transaksi) --}}
                                    @if ($index === 0)
                                        <td rowspan="{{ $itemsCount }}" class="px-5 py-4 align-top border-r border-base-content/5 bg-base-100/50">
                                            <div class="font-bold text-base-content/80 whitespace-nowrap mt-1">
                                                {{ $tx->transacted_at->format('d M Y') }}
                                            </div>
                                        </td>
                                        <td rowspan="{{ $itemsCount }}" class="px-5 py-4 align-top border-r border-base-content/5 bg-base-100/50">
                                            <div class="font-medium text-base-content/60 whitespace-nowrap mt-1">
                                                {{ $tx->transacted_at->format('H:i') }}
                                            </div>
                                        </td>
                                    @endif

                                    {{-- Kolom Rincian Barang --}}
                                    <td class="px-5 py-4 text-base-content/70 font-medium">
                                        {{ $item->category_name_snapshot }}
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums text-base-content/70 whitespace-nowrap">
                                        {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}
                                        <span class="text-[10px] uppercase ml-0.5 text-base-content/40">{{ $item->unit_snapshot }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums text-base-content/50 whitespace-nowrap">
                                        @ Rp {{ number_format((float) $item->price_per_unit_snapshot, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 text-right tabular-nums text-base-content/80 whitespace-nowrap">
                                        Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                    </td>

                                    {{-- Kolom Total & Poin (Hanya dirender di baris pertama tiap transaksi) --}}
                                    @if ($index === 0)
                                        <td rowspan="{{ $itemsCount }}" class="px-5 py-4 align-top text-right border-l border-base-content/5 bg-base-100/50">
                                            <div class="font-black text-primary tabular-nums whitespace-nowrap text-base mt-1">
                                                Rp {{ number_format((float) $tx->total_value, 0, ',', '.') }}
                                            </div>
                                        </td>
                                        <td rowspan="{{ $itemsCount }}" class="px-5 py-4 align-top text-center bg-base-100/50">
                                            @if ($tx->points_awarded > 0)
                                                <div class="mt-1">
                                                    <span class="inline-flex items-center justify-center px-2 py-1 rounded text-[11px] font-bold bg-success/10 text-success border border-success/20 whitespace-nowrap shadow-sm">
                                                        <x-mary-icon name="o-star" class="size-3 mr-1" />
                                                        +{{ $tx->points_awarded }}
                                                    </span>
                                                </div>
                                            @else
                                                <div class="mt-1 text-base-content/30">-</div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        @else
                            {{-- State jika ada transaksi tanpa rincian barang (Edge case) --}}
                            <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->even ? 'bg-base-content/[0.01]' : '' }}">
                                <td class="px-5 py-4 align-top border-r border-base-content/5">
                                    <div class="font-bold text-base-content/80 whitespace-nowrap mt-1">
                                        {{ $tx->transacted_at->format('d M Y') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top border-r border-base-content/5">
                                    <div class="font-medium text-base-content/60 whitespace-nowrap mt-1">
                                        {{ $tx->transacted_at->format('H:i') }}
                                    </div>
                                </td>
                                <td colspan="4" class="px-5 py-6 text-center text-base-content/40 text-sm italic">
                                    Tidak ada rincian barang tercatat.
                                </td>
                                <td class="px-5 py-4 align-top text-right border-l border-base-content/5">
                                    <div class="font-black text-primary tabular-nums whitespace-nowrap text-base mt-1">
                                        Rp {{ number_format((float) $tx->total_value, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-center">
                                    <div class="mt-1 text-base-content/30">-</div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center text-base-content/40 text-sm">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="bg-base-200 p-3 rounded-full mb-3">
                                        <x-mary-icon name="o-archive-box" class="size-6 text-base-content/40" />
                                    </div>
                                    Belum ada riwayat transaksi nabung.
                                </div>
                            </td>
                        </tr>
                    @endempty
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($this->transactions->hasPages())
        <div class="mt-4">
            {{ $this->transactions->links() }}
        </div>
    @endif
</section>