<?php

use App\Models\PointHistory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Histori Poin')] class extends Component {
    use WithPagination;

    #[Computed]
    public function histories()
    {
        return PointHistory::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    #[Computed]
    public function currentPoints(): int
    {
        return (int) (Auth::user()->balance?->points ?? 0);
    }
}; ?>

<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Histori Poin') }}"
        subtitle="{{ __('Riwayat perolehan dan penggunaan poin Anda.') }}"
        separator
    />

    {{-- Kartu Info Poin --}}
    <div class="rounded-2xl bg-base-300/60 border border-base-content/10 p-5 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-base-content/50 mb-3">
                <x-mary-icon name="o-star" class="size-4" />
                {{ __('Poin Saat Ini') }}
            </div>
            <div class="text-3xl font-black text-primary">
                {{ number_format($this->currentPoints, 0, ',', '.') }}
            </div>
            <div class="text-xs text-base-content/40 mt-1">{{ __('Total poin aktif Anda') }}</div>
        </div>
        <div class="bg-primary/10 p-3.5 rounded-2xl border border-primary/20">
            <x-mary-icon name="o-sparkles" class="size-8 text-primary" />
        </div>
    </div>

    {{-- Tabel Histori --}}
    <div class="rounded-2xl border border-base-content/10 bg-base-100 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-base-200/50 border-b border-base-content/10">
                    <tr>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tanggal</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Jam</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Jenis</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Poin</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right hidden md:table-cell">Saldo Poin</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] hidden lg:table-cell">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-base-content/5">
                    @forelse ($this->histories as $row)
                        <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->even ? 'bg-base-content/[0.01]' : '' }}">
                            <td class="px-5 py-4 font-bold text-base-content/80 whitespace-nowrap">
                                {{ $row->created_at->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 font-medium text-base-content/60 whitespace-nowrap">
                                {{ $row->created_at->format('H:i') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($row->type === 'earn')
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-success/10 text-success border border-success/20">
                                        Dapat
                                    </span>
                                @elseif ($row->type === 'redeem')
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-warning/10 text-warning border border-warning/20">
                                        Tukar
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-base-content/10 text-base-content/60 border border-base-content/20">
                                        Penyesuaian
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums whitespace-nowrap">
                                <span class="font-bold text-base {{ $row->points > 0 ? 'text-success' : ($row->points < 0 ? 'text-error' : 'text-base-content/70') }}">
                                    {{ $row->points > 0 ? '+' : '' }}{{ number_format($row->points, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums text-base-content/60 hidden md:table-cell whitespace-nowrap">
                                {{ number_format($row->balance_after, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4 text-base-content/60 hidden lg:table-cell max-w-[200px] truncate" title="{{ $row->description }}">
                                {{ $row->description ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-base-content/40 text-sm">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="bg-base-200 p-3 rounded-full mb-3">
                                        <x-mary-icon name="o-star" class="size-6 text-base-content/40" />
                                    </div>
                                    Belum ada riwayat poin.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($this->histories->hasPages())
        <div class="mt-4">
            {{ $this->histories->links() }}
        </div>
    @endif
</section>