<?php

use App\Models\BalanceHistory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Saldo')] class extends Component {
    use WithPagination;

    public string $bucket = '';

    public function updatingBucket(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function histories()
    {
        return BalanceHistory::query()
            ->where('user_id', Auth::id())
            ->when($this->bucket !== '', fn ($q) => $q->where('bucket', $this->bucket))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    #[Computed]
    public function balance()
    {
        return Auth::user()->balance;
    }
}; ?>

<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Saldo') }}"
        subtitle="{{ __('Rincian saldo dan pergerakannya.') }}"
        separator
    />

    {{-- Kartu Saldo --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl bg-base-300/60 border border-base-content/10 p-5">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-base-content/50 mb-3">
                <x-mary-icon name="o-banknotes" class="size-4" />
                {{ __('Saldo Tersedia') }}
            </div>
            <div class="text-3xl font-black text-success">
                Rp {{ number_format((float) ($this->balance->saldo_tersedia ?? 0), 0, ',', '.') }}
            </div>
            <div class="text-xs text-base-content/40 mt-1">{{ __('Siap dicairkan') }}</div>
        </div>

        <div class="rounded-2xl bg-base-300/60 border border-base-content/10 p-5">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-base-content/50 mb-3">
                <x-mary-icon name="o-clock" class="size-4" />
                {{ __('Saldo Tertahan') }}
            </div>
            <div class="text-3xl font-black text-warning">
                Rp {{ number_format((float) ($this->balance->saldo_tertahan ?? 0), 0, ',', '.') }}
            </div>
            <div class="text-xs text-base-content/40 mt-1">{{ __('Menunggu release admin') }}</div>
        </div>
    </div>

    {{-- Filter Bucket --}}
    <div class="flex items-center gap-2">
        <span class="text-sm text-base-content/50 font-medium mr-1">Filter:</span>
        <button
            wire:click="$set('bucket', '')"
            class="px-4 py-1.5 rounded-lg text-sm font-semibold border transition-colors
                {{ $bucket === '' ? 'bg-base-content text-base-100 border-base-content' : 'bg-transparent border-base-content/20 text-base-content/60 hover:border-base-content/40' }}"
        >Semua</button>
        <button
            wire:click="$set('bucket', 'tersedia')"
            class="px-4 py-1.5 rounded-lg text-sm font-semibold border transition-colors
                {{ $bucket === 'tersedia' ? 'bg-base-content text-base-100 border-base-content' : 'bg-transparent border-base-content/20 text-base-content/60 hover:border-base-content/40' }}"
        >Tersedia</button>
        <button
            wire:click="$set('bucket', 'tertahan')"
            class="px-4 py-1.5 rounded-lg text-sm font-semibold border transition-colors
                {{ $bucket === 'tertahan' ? 'bg-base-content text-base-100 border-base-content' : 'bg-transparent border-base-content/20 text-base-content/60 hover:border-base-content/40' }}"
        >Tertahan</button>
    </div>

    {{-- Tabel --}}
    <div class="rounded-2xl border border-base-content/10 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-base-content/10">
                        <th class="px-5 py-4 text-left text-[10px] font-black uppercase tracking-widest text-base-content/40">Tanggal</th>
                        <th class="px-4 py-4 text-left text-[10px] font-black uppercase tracking-widest text-base-content/40">Bucket</th>
                        <th class="px-4 py-4 text-left text-[10px] font-black uppercase tracking-widest text-base-content/40">Jenis</th>
                        <th class="px-4 py-4 text-right text-[10px] font-black uppercase tracking-widest text-base-content/40">Jumlah</th>
                        <th class="px-4 py-4 text-right text-[10px] font-black uppercase tracking-widest text-base-content/40 hidden md:table-cell">Saldo Setelah</th>
                        <th class="px-5 py-4 text-left text-[10px] font-black uppercase tracking-widest text-base-content/40 hidden lg:table-cell">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->histories as $row)
                        <tr class="border-b border-base-content/5 hover:bg-base-content/5 transition-colors {{ $loop->even ? 'bg-base-content/[0.02]' : '' }}">
                            <td class="px-5 py-5 font-semibold text-base-content/80 whitespace-nowrap">
                                {{ $row->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-4 py-5">
                                @if($row->bucket === 'tertahan')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-warning/15 text-warning border border-warning/20">
                                        Tertahan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-success/15 text-success border border-success/20">
                                        Tersedia
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-5 text-base-content/60 capitalize">{{ $row->type }}</td>
                            <td class="px-4 py-5 text-right tabular-nums font-bold whitespace-nowrap
                                {{ (float)$row->amount > 0 ? 'text-success' : 'text-error' }}">
                                {{ (float)$row->amount > 0 ? '+' : '' }}Rp {{ number_format((float)$row->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-5 text-right tabular-nums text-base-content/60 whitespace-nowrap hidden md:table-cell">
                                Rp {{ number_format((float)$row->balance_after, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-5 text-base-content/50 hidden lg:table-cell max-w-xs truncate" title="{{ $row->description }}">
                                {{ $row->description ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-base-content/40 text-sm">
                                Belum ada riwayat saldo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($this->histories->hasPages())
            <div class="px-5 py-4 border-t border-base-content/10">
                {{ $this->histories->links() }}
            </div>
        @endif
    </div>
</section>