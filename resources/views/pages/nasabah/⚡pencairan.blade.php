<?php

use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pencairan')] class extends Component {
    use WithPagination;

    #[Computed]
    public function withdrawals()
    {
        return WithdrawalRequest::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('processed_at')
            ->orderByDesc('id')
            ->paginate(15);
    }
}; ?>

<section class="w-full space-y-6">
    <x-mary-header
        title="{{ __('Pencairan') }}"
        subtitle="{{ __('Riwayat pencairan saldo Anda via cash atau transfer.') }}"
        separator
    />

    <div class="rounded-2xl border border-base-content/10 bg-base-100 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-base-200/50 border-b border-base-content/10">
                    <tr>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Tanggal</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Jam</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px]">Metode</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] hidden md:table-cell">Catatan</th>
                        <th class="px-5 py-4 font-bold text-base-content/50 uppercase tracking-wider text-[10px] text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-base-content/5">
                    @forelse ($this->withdrawals as $row)
                        <tr class="hover:bg-base-content/[0.02] transition-colors {{ $loop->even ? 'bg-base-content/[0.01]' : '' }}">
                            <td class="px-5 py-4 font-bold text-base-content/80 whitespace-nowrap">
                                {{ $row->processed_at->format('d M Y') }}
                            </td>
                            <td class="px-5 py-4 font-medium text-base-content/60 whitespace-nowrap">
                                {{ $row->processed_at->format('H:i') }}
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($row->method === 'transfer')
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-info/10 text-info border border-info/20">
                                        Transfer
                                    </span>
                                    @if ($row->bank_name)
                                        <div class="text-[11px] text-base-content/50 mt-1.5 font-medium">
                                            {{ $row->bank_name }} <span class="mx-0.5">•</span> {{ $row->account_number }}
                                        </div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-success/10 text-success border border-success/20">
                                        Cash
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-base-content/60 hidden md:table-cell max-w-[200px] truncate" title="{{ $row->notes }}">
                                {{ $row->notes ?? '—' }}
                            </td>
                            <td class="px-5 py-4 text-right tabular-nums whitespace-nowrap">
                                <span class="font-black text-base-content/80 text-base">
                                    Rp {{ number_format((float) $row->amount, 0, ',', '.') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center text-base-content/40 text-sm">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="bg-base-200 p-3 rounded-full mb-3">
                                        <x-mary-icon name="o-banknotes" class="size-6 text-base-content/40" />
                                    </div>
                                    Belum ada riwayat pencairan saldo.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($this->withdrawals->hasPages())
        <div class="mt-4">
            {{ $this->withdrawals->links() }}
        </div>
    @endif
</section>